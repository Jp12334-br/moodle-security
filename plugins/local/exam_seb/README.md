# Preparação de provas com Safe Exam Browser

Disponibiliza no curso o instalador e o manual do Safe Exam Browser, orienta o aluno no teste de preparação e abre a avaliação com a conta Moodle que iniciou o acesso.

## Instalação e uso

Instale em `public/local/exam_seb` e execute a atualização do Moodle. No ambiente integrado, use `scripts/install-seb.ps1` para disponibilizar o instalador aos alunos.

Consulte os [guias do ambiente Moodle](https://github.com/Jp12334-br/moodle-security/tree/main/docs) para a instalação integrada e os testes.

## Funcionamento do plugin

Plugin local do Moodle 5.2 responsável pela preparação do Safe Exam Browser no
nível do curso e validação prévia de dispositivo.

- Exibe o instalador Windows homologado no topo de cursos com pelo menos uma prova SEB.
- Exibe, junto ao instalador, um manual ilustrado com o fluxo completo de
  instalação do SEB 3.10.2.920 no Windows.
- O executável é armazenado pelo File API do Moodle. O endpoint aceita somente
  o pacote homologado `SEB_3.10.2.920_SetupBundle.exe` com os hashes fixados no
  código.
- Mantém o download do instalador fora da página do questionário.
- **Validação de Dispositivo (Passe de 30 Dias):** Em cursos com provas SEB, todas as provas
  são exibidas desativadas e em cor cinza com bloqueio de clique enquanto o usuário
  não validar o SEB. No topo da página, um botão permite realizar o teste rápido (10 segundos).
- **Fluxo do Teste Rápido de Validação:**
  1. O usuário clica em **"Realizar Teste Rápido do SEB"** na página do curso ou questionário.
  2. O navegador dispara o protocolo `sebs://` chamando `/local/exam_seb/verify_config.php` com um token temporário assinado de uso único (15 minutos).
  3. O SEB baixa dinamicamente a configuração `.seb` gerada para o teste, abrindo o navegador seguro diretamente em `/local/exam_seb/verify_client.php`.
  4. O endpoint `/local/exam_seb/verify_client.php` valida os cabeçalhos/User-Agent do SEB, concede validade de 30 dias para o estudante (`local_exam_seb_valid_until`) e aciona a saída automática do SEB via `quitURL`.
  5. Com o passe ativo, todas as provas em todos os cursos abrem normalmente sem repetir o teste.
  6. Quando faltarem 5 dias ou menos para a expiração do passe, um alerta é exibido no card do curso com a opção de renovação antecipada.
- Exibe na página do questionário o botão **Iniciar a avaliação**, que usa o
  link `sebs://` nativo para abrir aquela prova exata no SEB quando o usuário estiver validado,
  ou o bloco de pre-flight com orientações e teste rápido se ainda não estiver validado.
- Não oferece o download HTTP manual do arquivo `.seb` aos estudantes.

O executável (cerca de 379 MB) **não** faz parte do Git. Importe o arquivo
oficial no servidor depois de instalar o plugin:

```bash
php public/local/exam_seb/cli/import_installer.php \
  --file=/caminho/SEB_3.10.2.920_SetupBundle.exe
```

O comando valida tamanho, SHA-1 e SHA-256 antes de gravar no File API. Também é
possível enviar o mesmo arquivo na página de configuração do plugin; qualquer
conteúdo divergente fica indisponível aos estudantes.

O PDF faz parte do plugin e é publicado automaticamente pela mesma implantação:

```text
manual/pt_br/manual-instalacao-seb.pdf
```

Para redesenhar o guia, instale o ReportLab e execute:

```bash
python manual/generate_manual.py
```

O modelo `.seb` canônico é instalado automaticamente no recurso nativo do
Moodle com o nome `Moodle Security - SEB Windows 3.10.2 (Padrão)`. Questionários com SEB e
sem tentativas são forçados a usar esse modelo; questionários com tentativas não
são reconfigurados para preservar as chaves já utilizadas.

### Verificação

Use os testes com registros temporários fornecidos pelo projeto:

```bash
docker compose exec --user www-data moodle php /opt/moodle/verify-seb.php
```

Consulte `docs/seb.md` na raiz para implantação, recuperação de tentativas e limites dos testes.
