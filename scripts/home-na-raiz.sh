#!/bin/bash
set -euo pipefail

test -f /var/www/html/eventos-academicos/index.php
test -s /etc/letsencrypt/live/trabpraticaprog.aureacorp.com.br/fullchain.pem
test -s /etc/letsencrypt/live/trabpraticaprog.aureacorp.com.br/privkey.pem
apache2ctl configtest

copia=$(mktemp -d /root/eventos-antes-raiz.XXXXXX)
cp -a /etc/apache2 "$copia/apache2"
cp -a /var/www/html/eventos-academicos "$copia/projeto"

cat > /etc/apache2/sites-available/000-000-eventos-raiz.conf <<'APACHE'
<VirtualHost *:80>
    ServerName trabpraticaprog.aureacorp.com.br
    Redirect permanent / https://trabpraticaprog.aureacorp.com.br/
</VirtualHost>

<VirtualHost *:443>
    ServerName trabpraticaprog.aureacorp.com.br
    DocumentRoot /var/www/html/eventos-academicos
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/trabpraticaprog.aureacorp.com.br/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/trabpraticaprog.aureacorp.com.br/privkey.pem
    IncludeOptional /etc/letsencrypt/options-ssl-apache.conf

    <Directory /var/www/html/eventos-academicos>
        Options -Indexes
        AllowOverride None
        DirectoryIndex index.php
        Require all granted
    </Directory>

    <Directory /var/www/html/eventos-academicos/config>
        Require all denied
    </Directory>
</VirtualHost>
APACHE

a2enmod ssl
a2ensite 000-000-eventos-raiz.conf
if ! apache2ctl configtest; then
    a2dissite 000-000-eventos-raiz.conf
    echo "Configuracao nao aplicada. Copia anterior: $copia" >&2
    exit 1
fi

python3 <<'PYTHON'
from pathlib import Path
raiz = Path('/var/www/html/eventos-academicos')
for nome in ['includes/header.php', 'actions/salvar_evento.php',
             'actions/atualizar_evento.php', 'actions/excluir_evento.php']:
    arquivo = raiz / nome
    texto = arquivo.read_text(encoding='utf-8')
    arquivo.write_text(texto.replace('/eventos-academicos', ''), encoding='utf-8')
PYTHON

for arquivo in includes/header.php actions/salvar_evento.php actions/atualizar_evento.php actions/excluir_evento.php; do
    php -l "/var/www/html/eventos-academicos/$arquivo" >/dev/null
done
systemctl reload apache2

curl --fail --silent --show-error --max-time 20 \
    --resolve trabpraticaprog.aureacorp.com.br:443:127.0.0.1 \
    https://trabpraticaprog.aureacorp.com.br/ > "$copia/home.html"
grep -q 'pagina-inicial' "$copia/home.html"
if grep -q 'Não foi possível carregar os eventos' "$copia/home.html"; then
    echo "A home informou uma falha ao consultar os eventos. Copia: $copia" >&2
    exit 1
fi
if grep -q '/eventos-academicos/' "$copia/home.html"; then
    echo "A home ainda contem links com o caminho antigo. Copia: $copia" >&2
    exit 1
fi
curl --fail --silent --show-error --max-time 20 \
    --resolve trabpraticaprog.aureacorp.com.br:443:127.0.0.1 \
    https://trabpraticaprog.aureacorp.com.br/thx.php > "$copia/obrigado.html"
grep -q '<h1>Obrigado</h1>' "$copia/obrigado.html"

printf '\nHOME CONFIGURADA NA RAIZ\n'
printf 'https://trabpraticaprog.aureacorp.com.br/\n'
printf 'Obrigado: https://trabpraticaprog.aureacorp.com.br/thx.php\n'
printf 'Copia anterior: %s\n' "$copia"
