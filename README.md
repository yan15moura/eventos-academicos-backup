# Gerenciamento de Eventos Acadêmicos

Projeto da disciplina de Prática de Programação, com PHP, MariaDB/MySQL e visual em preto e rosa com a fonte VT323.

Backup preparado em **11/12/2026**, com código, banco contendo **100 eventos fictícios e 100 fotos PNG**, prints e scripts usados na publicação da VPS.

## Funcionalidades

- Cadastro, listagem, edição e exclusão de eventos.
- Nome, categoria, local, data, horário, responsável, descrição e vagas.
- Upload e prévia de imagens PNG de até 3 MB; fotos armazenadas no banco e imagem de exemplo por padrão.
- Bloqueio de datas anteriores a hoje, considerando o horário de Brasília.
- Tipo acrescentado ao nome no PHP ao salvar, sem alteração automática durante a digitação.
- Cinco carrosséis na home, com setas e troca automática a cada 10 segundos.
- Eventos ordenados pelo cadastro mais recente em cada seção.
- Página `thx.php` com o agradecimento final e página de teste da conexão.

## Prints

Capturas do projeto em 11/12/2026. Os prints de cadastro e edição foram fornecidos pelo autor.

### Home

![Home com os próximos eventos](docs/prints/home.jpg)

[Ver a home completa com os cinco carrosséis](docs/prints/home-completa.jpg).

### Cadastro

![Formulário de cadastro](docs/prints/cadastro.png)

### Edição

![Formulário de edição](docs/prints/edicao.png)

### Eventos cadastrados

![Lista de eventos](docs/prints/lista-eventos.jpg)

### Agradecimento

![Página de agradecimento](docs/prints/obrigado.jpg)

[Print do teste da conexão](docs/prints/conexao.jpg) · [Print da página Sobre](docs/prints/sobre.jpg).

## Conteúdo do backup

| Caminho | Conteúdo |
| --- | --- |
| `index.php`, `form_evento.php`, `thx.php` e pastas `actions`, `config`, `css`, `images`, `includes`, `pages` | Código atual do projeto local |
| `database/eventos_academicos.sql.xz` | Exportação atual do banco do PC, incluindo as fotos |
| `backups/versao-enviada-vps/` | ZIP e SQL originais enviados à VPS; o SQL está compactado em XZ |
| `scripts/` | Publicação, HTTPS, port knocking e configuração da home na raiz |
| `tools/restaurar-banco.py` | Descompactação, verificação e importação opcional do banco no XAMPP |
| `backup-manifest.json` | Origem dos dados, tamanhos e hashes SHA-256 |
| `docs/RESTAURO.md` | Procedimento de restauração no PC e na VPS |

Os arquivos `.sql.xz` contêm o SQL completo, sem perda. A integridade foi conferida descompactando e comparando o SHA-256 com o SQL original.

## Rodar no PC

1. Inicie Apache e MySQL no XAMPP.
2. Copie **somente os arquivos PHP da raiz e as pastas do código** para `C:\xampp\htdocs\eventos-academicos`. Mantenha `database`, `backups`, `docs`, `scripts` e `tools` fora da pasta publicada pelo Apache.
3. No terminal, dentro da pasta deste repositório, execute com Python 3.11 ou mais recente:

```powershell
python tools/restaurar-banco.py database/eventos_academicos.sql.xz --importar
```

Esse comando substitui a tabela de eventos local pelo backup. Ele usa o padrão do XAMPP deste projeto: usuário `root`, sem senha e banco `eventos_academicos`.

4. Abra `http://localhost/eventos-academicos/`.

O código versionado mantém o caminho local `/eventos-academicos`. Na VPS, o script `scripts/home-na-raiz.sh` ajusta os caminhos para a raiz do domínio.

## Restaurar a VPS

Siga [docs/RESTAURO.md](docs/RESTAURO.md). Os scripts foram preparados para Debian 12 e para o domínio utilizado na apresentação.

## Escopo deste backup

O banco atual foi exportado do PC. Também foi preservado o SQL original enviado ao servidor. Alterações feitas exclusivamente no banco da VPS depois daquela importação podem não estar nestas cópias, pois não houve acesso SSH autenticado para exportar o estado atual do servidor.

Senhas da VPS, chaves SSH, chaves privadas do certificado e arquivos pessoais do servidor não fazem parte deste repositório. A configuração versionada de conexão é a configuração local do XAMPP; o instalador cria credenciais próprias na VPS.
