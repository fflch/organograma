# Organograma

Organograma de uma unidade USP com setores, chefias e % de gratificação das funções (Anexos II e III da DRH).

A página não consulta o replicado. Um comando copia `SETOR` e as designações de `LOCALIZAPESSOA`
para o banco local uma vez por dia, de madrugada, e a página lê só essa cópia. Não há CRUD: os dados
vêm sempre do replicado.

## Instalação

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate

Em produção, `APP_URL` deve ser o endereço público com `https` (ex.: `https://organograma.fflch.usp.br`):
o tema usa esse valor no `<base href>` e, com `http`, o navegador bloqueia os scripts (a página fica sem o organograma).

Preencha no `.env` a conexão do replicado (`REPLICADO_HOST`, `REPLICADO_PORT`, `REPLICADO_DATABASE`,
`REPLICADO_USERNAME`, `REPLICADO_PASSWORD`) e a unidade (`ORGANOGRAMA_CODUND`, padrão 8).

Primeira carga:

    php artisan organograma:atualizar

Com Docker:

    docker compose up --build -d
    docker exec -it organograma php artisan migrate
    docker exec -it organograma php artisan organograma:atualizar

## Atualização automática

O comando está agendado para todo dia às `ORGANOGRAMA_HORARIO` (padrão 03:00, horário de Brasília).
O agendador do Laravel precisa de uma linha no cron do servidor:

    * * * * * cd /caminho/do/organograma && php artisan schedule:run >> /dev/null 2>&1

Com Docker, no cron do host:

    * * * * * docker exec organograma php artisan schedule:run >> /dev/null 2>&1

A saída de cada execução fica em `storage/logs/organograma-atualizar.log`.
Para conferir o agendamento: `php artisan schedule:list`.

## Comando

    php artisan organograma:atualizar [--codund=8] [--salvar-json=pasta] [--json=pasta]

- `--codund`: unidade (padrão `ORGANOGRAMA_CODUND`)
- `--salvar-json=pasta`: também guarda o resultado das consultas em `setor.json` e `chefes.json`
- `--json=pasta`: importa desses arquivos sem acessar o replicado (útil em desenvolvimento)

A cópia local é trocada inteira numa transação. Se a consulta não trouxer nenhum setor, a cópia
anterior é mantida e o comando termina com erro.

## Regras

- Hierarquia: `SETOR.codsetspe`. Ativo = sem `dtadtvset` (ou com data futura) e `stavalogn <> 'N'`.
- Chefia: `LOCALIZAPESSOA.tipvinext = 'Servidor Designado'`, com função iniciada por Chefe, Ch Depart ou Diretor.
- %: Anexos II (chefias) e III (assessoria/apoio) da DRH. A tabela fica em `config/organograma.php`.
  Funções docentes (Diretor, Ch. Depto., Vice, CCP, CoC, comissões…) não estão nos anexos e não aparecem.
- Docentes não aparecem. A exceção é um docente com função de servidor dos anexos (ex.: Chefe Serviço III),
  que aparece nessa função.
- Nos Departamentos de Ensino, o card e o painel mostram a secretaria do departamento (Sec Depto Ens Usp)
  no lugar do chefe.
- A mesma vaga (mesmo `codfncetr` no setor) com duas pessoas conta uma vez só.
- Na página, Departamentos e secretarias ficam ocultos e fora da soma por padrão. O ramo da Biblioteca
  fica oculto por padrão, mas é sempre somado.

## Onde está cada coisa

- `app/Console/Commands/AtualizarOrganograma.php`: consulta o replicado e grava a cópia local
- `routes/console.php`: agendamento diário
- `app/Services/Organograma.php`: monta os nós (setores + pessoas + %) a partir da cópia local
- `resources/views/index.blade.php`: página do organograma (D3 em `public/js/d3.min.js`)
- `database/migrations/*_create_setores_table.php`, `*_create_designacoes_table.php` e `*_create_pessoas_table.php`: tabelas locais

## Imagem Docker

A cada tag publicada no GitHub, o workflow `.github/workflows/docker.yml` gera a imagem e envia para
`ghcr.io/<usuario-ou-org>/organograma:<tag>`:

    git tag 1.0.0
    git push origin 1.0.0

O `.dockerignore` impede que o `.env` e os logs entrem na imagem.
