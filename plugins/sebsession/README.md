# Controle de sessão da prova

Vincula a tentativa à sessão Moodle que a iniciou. Durante a prova, o navegador envia sinais periódicos de atividade para que o servidor aplique as regras de encerramento.

## Instalação e uso

Instale em `public/mod/quiz/accessrule/sebsession` e execute a atualização do Moodle. Para verificar o comportamento, use uma tentativa de teste em um questionário que exige o Safe Exam Browser.

Consulte os [guias do ambiente Moodle](https://github.com/Jp12334-br/moodle-security/tree/main/docs) para a instalação integrada e os testes.

## Funcionamento do plugin

Regra de acesso complementar ao SEB nativo do Moodle 5.2. Ela é ativada
automaticamente em todo questionário que exige SEB e aplica a política do Moodle Security:

1. a tentativa real é vinculada à sessão Moodle que a iniciou;
2. a página da tentativa envia heartbeat a cada 10 segundos;
3. troca de sessão, saída da página ou mais de 30 segundos sem heartbeat encerra
   a tentativa em curso de forma permanente;
4. páginas de tentativa, a ação "Continuar tentativa" e o processamento das
   respostas são protegidos no servidor;
5. depois do encerramento, o Moodle pode oferecer uma nova tentativa conforme o
   limite configurado no questionário.

Não existe botão administrativo próprio. A tentativa encerrada permanece no
relatório do questionário, com as respostas que já tinham sido gravadas.

Tentativas que já estavam abertas antes da instalação são adotadas uma única
vez na primeira página acessada, para evitar um bloqueio surpresa durante a
implantação. Tentativas iniciadas depois da instalação falham de modo fechado
se o registro de sessão não existir.
