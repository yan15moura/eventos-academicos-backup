# Restauração do projeto

## Apresentação pelo XAMPP

O banco mais recente do PC está em `database/eventos_academicos.sql.xz`. Ele inclui os 100 eventos e as fotos PNG como BLOB.

1. Ligue Apache e MySQL no XAMPP.
2. Copie os arquivos PHP da raiz e as pastas `actions`, `config`, `css`, `images`, `includes` e `pages` para `C:\xampp\htdocs\eventos-academicos`.
3. Abra um terminal na pasta do repositório e execute:

```powershell
python tools/restaurar-banco.py database/eventos_academicos.sql.xz --importar
```

O programa exige Python 3.11 ou mais recente. Primeiro descompacta o arquivo, verifica o hash do SQL e depois importa no MySQL local. O banco de eventos existente será substituído pelo backup; guarde uma exportação antes caso ele tenha dados novos.

Caso o cliente MySQL não seja encontrado automaticamente:

```powershell
python tools/restaurar-banco.py database/eventos_academicos.sql.xz --importar --mysql "C:/xampp/mysql/bin/mysql.exe"
```

Se o SQL já tiver sido descompactado em uma tentativa anterior, use o arquivo existente para importar pelo cliente MySQL, ou descompacte o backup em outra pasta.

Depois, abra:

- `http://localhost/eventos-academicos/`
- `http://localhost/eventos-academicos/pages/testar_conexao.php`
- `http://localhost/eventos-academicos/thx.php`

## VPS Debian 12

Os scripts usam o domínio `trabpraticaprog.aureacorp.com.br`, a pasta `/var/www/html/eventos-academicos` e os nomes de arquivo abaixo. O registro A do domínio deve apontar para a VPS que será utilizada.

### 1. Preparar os arquivos

Em um PC com Python, descompacte o SQL da versão originalmente enviada à VPS:

```bash
python tools/restaurar-banco.py backups/versao-enviada-vps/eventos_academicos.sql.xz
```

Envie para `/root/` da VPS:

- `backups/versao-enviada-vps/eventos-academicos.zip`
- O `eventos_academicos.sql` gerado ao lado do `.sql.xz`
- Os quatro arquivos da pasta `scripts/`

O instalador verifica os hashes desse par de arquivos. Para restaurar o banco atual do PC em vez da versão enviada à VPS, publique primeiro essa versão e depois importe `database/eventos_academicos.sql.xz` conforme a seção seguinte.

### 2. Publicar o projeto e importar a versão enviada à VPS

Como root, execute:

```bash
bash /root/publicar-eventos.sh
```

Esse script instala as dependências, preserva uma cópia do estado anterior, extrai o ZIP do Windows, importa o banco com as fotos, cria um usuário do banco com permissões de cadastro/listagem/edição/exclusão, configura o Apache e testa as páginas e uma foto.

### 3. Reaplicar o acesso web por sequência de portas

```bash
bash /root/port-knocking-web.sh
```

Esse script configura a sequência TCP `6767 → 1507 → 9898`, com tolerância a repetições e acesso a 80/443 por 10 minutos para o IP liberado. A navegação normal não renova o prazo. A liberação é por IPv4; o acesso web por IPv6 permanece bloqueado.

O script controla apenas as portas web. Não substitui autenticação do projeto, nem configura a segurança do SSH ou dos demais serviços da VPS. Outros computadores que compartilhem o mesmo IP público também ficam abrangidos pela liberação daquele IP.

### 4. Configurar o certificado HTTPS

```bash
bash /root/ativar-https-eventos.sh
```

O Apache é pausado durante a validação HTTP do Certbot. Uma regra temporária permite a validação pela porta 80; ao final, essa exceção é removida e o Apache é iniciado novamente. O script configura os hooks de renovação, habilita o timer do Certbot e faz uma tentativa de renovação de teste.

### 5. Colocar a home na raiz do domínio

```bash
bash /root/home-na-raiz.sh
```

Esse script configura o domínio para abrir a home diretamente em `/` e adapta os caminhos dos menus e redirecionamentos na cópia do servidor. O código local no XAMPP permanece com o prefixo `/eventos-academicos`.

Os endereços finais são `https://trabpraticaprog.aureacorp.com.br/` e `https://trabpraticaprog.aureacorp.com.br/thx.php`.

## Importar o banco atual do PC na VPS

Depois de descompactar `database/eventos_academicos.sql.xz`, envie esse SQL com um nome distinto, como `/root/eventos_academicos-atual.sql`. Faça uma cópia do banco existente antes de substituir os dados:

```bash
mariadb-dump --single-transaction --hex-blob --max-allowed-packet=64M eventos_academicos > /root/eventos-antes-restauro.sql
mariadb --max-allowed-packet=64M eventos_academicos < /root/eventos_academicos-atual.sql
```

## Conferir o resultado

- Abra a home e o teste de conexão.
- Confira as imagens e a página de agradecimento.
- Faça um cadastro de teste, edite e exclua somente esse cadastro.
- Confira os IPs autorizados com `nft list set inet web_knock liberados`.
- Confira o HTTPS e a renovação com `certbot certificates` e `certbot renew --dry-run`.

As cópias automáticas dos scripts ficam em pastas como `/root/eventos-backup.*`, `/root/eventos-antes-raiz.*` e `/root/apache-antes-https.*`.
