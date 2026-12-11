"""Descompacta o backup e, opcionalmente, importa no MySQL/MariaDB local."""
from pathlib import Path
import argparse
import hashlib
import json
import lzma
import shutil
import subprocess

argumentos = argparse.ArgumentParser(description=__doc__)
argumentos.add_argument('arquivo', type=Path)
argumentos.add_argument('--importar', action='store_true')
argumentos.add_argument('--mysql', help='Caminho do cliente mysql.exe ou mariadb')
opcoes = argumentos.parse_args()
arquivo = opcoes.arquivo.resolve()
if arquivo.suffix != '.xz':
    argumentos.error('Informe um arquivo .sql.xz deste backup.')
destino = arquivo.with_suffix('')
if destino.exists():
    argumentos.error('O SQL já existe. Use esse arquivo ou escolha outra pasta para descompactar.')
with lzma.open(arquivo, 'rb') as entrada, destino.open('xb') as saida:
    shutil.copyfileobj(entrada, saida, length=1024 * 1024)
with destino.open('rb') as entrada:
    hash_sql = hashlib.file_digest(entrada, 'sha256').hexdigest()
manifesto = Path(__file__).resolve().parents[1] / 'backup-manifest.json'
if manifesto.is_file():
    dados = json.loads(manifesto.read_text(encoding='utf-8'))
    esperado = next((banco['sha256_sql'] for banco in dados['bancos']
                     if (Path(__file__).resolve().parents[1] / banco['arquivo']).resolve() == arquivo), None)
    if esperado and hash_sql != esperado:
        raise SystemExit('O SQL não passou na verificação de integridade. Não será importado.')
print('SQL restaurado:', destino)
print('SHA256:', hash_sql)
if opcoes.importar:
    cliente = opcoes.mysql or shutil.which('mariadb') or shutil.which('mysql')
    if not cliente and Path('C:/xampp/mysql/bin/mysql.exe').is_file():
        cliente = 'C:/xampp/mysql/bin/mysql.exe'
    if not cliente:
        argumentos.error('Cliente não encontrado. Informe --mysql com o caminho do executável.')
    conexao = [cliente, '--host=127.0.0.1', '--user=root', '--max-allowed-packet=64M']
    subprocess.run(conexao + ['--execute=CREATE DATABASE IF NOT EXISTS eventos_academicos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;'], check=True)
    with destino.open('rb') as entrada:
        subprocess.run(conexao + ['eventos_academicos'], stdin=entrada, check=True)
    print('Banco importado no MySQL/MariaDB local. O banco anterior foi substituído pelo backup.')
