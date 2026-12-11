#!/bin/bash
set -euo pipefail
umask 077
trap 'printf "\nPublicacao interrompida. Copia anterior: %s\n" "${copia:-ainda nao criada}" >&2' ERR

dominio='trabpraticaprog.aureacorp.com.br'
destino='/var/www/html/eventos-academicos'
arquivoZip='/root/eventos-academicos.zip'
arquivoSql='/root/eventos_academicos.sql'

if [ "$(id -u)" -ne 0 ]; then
    echo 'Execute este instalador como root.' >&2
    exit 1
fi
test -s "$arquivoZip"
test -s "$arquivoSql"
sha256sum -c - <<'ARQUIVOS'
1c0f8a0fbedf2088051ac5ff65af1218178645c0fea5778e6d6de4a6352fef0f  /root/eventos-academicos.zip
089305cfe7369b0608e2ed2811ce9e0e3dfc77d3a6d86f5d46843e7491582d40  /root/eventos_academicos.sql
ARQUIVOS
if [ -L "$destino" ]; then
    echo 'A pasta de destino é um link. Confira o caminho antes de continuar.' >&2
    exit 1
fi

apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y apache2 mariadb-server php \
    libapache2-mod-php php-mysql php-mbstring php-common python3 curl openssl
systemctl enable --now mariadb apache2

copia=$(mktemp -d /root/eventos-backup.XXXXXX)
cp -a /etc/apache2 "$copia/apache2"
if [ -f /etc/mysql/mariadb.conf.d/60-eventos.cnf ]; then
    cp -a /etc/mysql/mariadb.conf.d/60-eventos.cnf "$copia/"
fi
if mariadb --batch --skip-column-names -e "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='eventos_academicos'" | grep -q '^eventos_academicos$'; then
    mariadb-dump --single-transaction --hex-blob --max-allowed-packet=64M \
        eventos_academicos > "$copia/banco-anterior.sql"
fi

temporario=$(mktemp -d /root/eventos-publicacao.XXXXXX)
export EVENTOS_ZIP="$arquivoZip" EVENTOS_TEMP="$temporario"
python3 <<'PYTHON'
import os
import shutil
import stat
from pathlib import Path, PurePosixPath
from zipfile import ZipFile

base = Path(os.environ['EVENTOS_TEMP']).resolve()
with ZipFile(os.environ['EVENTOS_ZIP']) as pacote:
    arquivos = []
    for item in pacote.infolist():
        nome = item.filename.replace('\\', '/')
        caminho = PurePosixPath(nome)
        if (caminho.is_absolute() or '..' in caminho.parts
                or not caminho.parts or caminho.parts[0] != 'eventos-academicos'
                or stat.S_ISLNK(item.external_attr >> 16)):
            raise SystemExit('Caminho inesperado no ZIP: ' + item.filename)
        destino = base.joinpath(*caminho.parts)
        if not destino.resolve().is_relative_to(base):
            raise SystemExit('Caminho fora da pasta de extração: ' + item.filename)
        arquivos.append((item, destino, nome.endswith('/')))
    for item, destino, diretorio in arquivos:
        if diretorio:
            destino.mkdir(parents=True, exist_ok=True)
        else:
            destino.parent.mkdir(parents=True, exist_ok=True)
            with pacote.open(item) as entrada, destino.open('wb') as saida:
                shutil.copyfileobj(entrada, saida)

raiz = Path(os.environ['EVENTOS_TEMP']) / 'eventos-academicos'
for nome in ['index.php', 'thx.php', 'config/conexao.php', 'includes/header.php', 'css/style.css']:
    if not (raiz / nome).is_file():
        raise SystemExit('Arquivo obrigatório ausente: ' + nome)
PYTHON

origem="$temporario/eventos-academicos"
while IFS= read -r -d '' arquivo; do
    php -l "$arquivo" >/dev/null
done < <(find "$origem" -type f -name '*.php' -print0)

cat > /etc/mysql/mariadb.conf.d/60-eventos.cnf <<'CONFIG'
[mysqld]
max_allowed_packet = 16M
CONFIG
mariadb -e 'SET GLOBAL max_allowed_packet = 16777216;'
mariadb -e 'CREATE DATABASE IF NOT EXISTS eventos_academicos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;'
printf '\nImportando o banco com as fotos...\n'
mariadb --max-allowed-packet=64M eventos_academicos < "$arquivoSql"

usuarioBanco="eventos_$(openssl rand -hex 5)"
senhaBanco=$(openssl rand -hex 24)
mariadb <<SQL
CREATE USER '$usuarioBanco'@'127.0.0.1' IDENTIFIED BY '$senhaBanco';
GRANT SELECT, INSERT, UPDATE, DELETE ON eventos_academicos.* TO '$usuarioBanco'@'127.0.0.1';
SQL

cat > "$origem/config/conexao.php" <<PHP
<?php
// Conexão do projeto com o banco da VPS.
\$host = '127.0.0.1';
\$porta = 3306;
\$dbname = 'eventos_academicos';
\$usuario = '$usuarioBanco';
\$senha = '$senhaBanco';

\$pdo = new PDO(
    "mysql:host=\$host;port=\$porta;dbname=\$dbname;charset=utf8mb4",
    \$usuario,
    \$senha
);
\$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
\$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
PHP
php -l "$origem/config/conexao.php" >/dev/null
cp "$origem/config/conexao.php" "$copia/conexao-vps.php"

versaoPhp=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
test -d "/etc/php/$versaoPhp/apache2/conf.d"
if [ -f "/etc/php/$versaoPhp/apache2/conf.d/99-eventos.ini" ]; then
    cp -a "/etc/php/$versaoPhp/apache2/conf.d/99-eventos.ini" "$copia/"
fi
cat > "/etc/php/$versaoPhp/apache2/conf.d/99-eventos.ini" <<'CONFIG'
upload_max_filesize = 3M
post_max_size = 8M
CONFIG

install -d -m 755 /var/www/html
if [ -e "$destino" ]; then
    mv -- "$destino" "$copia/projeto-anterior"
fi
mv -- "$origem" "$destino"
chown -R root:www-data "$destino"
find "$destino" -type d -exec chmod 755 {} +
find "$destino" -type f -exec chmod 644 {} +
chmod 640 "$destino/config/conexao.php"

cat > /etc/apache2/conf-available/eventos-academicos.conf <<'APACHE'
Alias /eventos-academicos /var/www/html/eventos-academicos

<Directory /var/www/html/eventos-academicos>
    Options -Indexes
    AllowOverride None
    DirectoryIndex index.php
    Require all granted
</Directory>

<Directory /var/www/html/eventos-academicos/config>
    Require all denied
</Directory>
APACHE
a2enconf eventos-academicos
apache2ctl configtest
systemctl reload apache2

php -r 'require "/var/www/html/eventos-academicos/config/conexao.php"; echo "Eventos importados: ", $pdo->query("SELECT COUNT(*) FROM eventos")->fetchColumn(), PHP_EOL; echo "Eventos com foto: ", $pdo->query("SELECT COUNT(*) FROM eventos WHERE foto IS NOT NULL AND OCTET_LENGTH(foto)>0")->fetchColumn(), PHP_EOL;'

opcoesCurl=(--fail --silent --show-error --location --max-time 20
    --resolve "$dominio:80:127.0.0.1"
    --resolve "$dominio:443:127.0.0.1")
endereco="http://$dominio/eventos-academicos"
curl "${opcoesCurl[@]}" "$endereco/pages/testar_conexao.php" > "$copia/teste-conexao.html"
grep -q 'Conexão com o banco eventos_academicos realizada com sucesso' "$copia/teste-conexao.html"
curl "${opcoesCurl[@]}" "$endereco/index.php" > "$copia/teste-home.html"
if grep -q 'Não foi possível carregar os eventos' "$copia/teste-home.html"; then
    echo "A home informou uma falha. Confira o log do Apache. Cópia: $copia" >&2
    exit 1
fi
curl "${opcoesCurl[@]}" "$endereco/thx.php" > "$copia/teste-obrigado.html"
grep -q '<h1>Obrigado</h1>' "$copia/teste-obrigado.html"

idFoto=$(mariadb --batch --skip-column-names eventos_academicos -e 'SELECT id FROM eventos WHERE foto IS NOT NULL AND OCTET_LENGTH(foto)>0 ORDER BY id DESC LIMIT 1;')
if [ -n "$idFoto" ]; then
    hashEsperado=$(mariadb --batch --skip-column-names eventos_academicos -e "SELECT SHA2(foto,256) FROM eventos WHERE id=$idFoto;")
    curl "${opcoesCurl[@]}" "$endereco/pages/foto_evento.php?id=$idFoto" > "$copia/teste-foto.png"
    hashRecebido=$(sha256sum "$copia/teste-foto.png" | awk '{print $1}')
    test "$hashEsperado" = "$hashRecebido"
fi

printf '\nPUBLICACAO CONCLUIDA\n'
printf 'Projeto: https://%s/eventos-academicos/\n' "$dominio"
printf 'Obrigado: https://%s/eventos-academicos/thx.php\n' "$dominio"
printf 'Copia anterior e testes: %s\n' "$copia"
printf 'O certificado e as regras de port knocking existentes foram preservados.\n'
