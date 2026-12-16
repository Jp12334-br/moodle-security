# Criar uma prova e acompanhar a fiscalização

## Criar o questionário

1. Entre como professor, abra o questionário no curso e clique em **Importar avaliação**, no cabeçalho. Também é possível abrir o importador pelo banco de questões.
2. Dê um título à prova. Cole a avaliação completa no campo de texto ou selecione um PDF com texto selecionável. Deixe **Identificar pelo texto da avaliação** como idioma e clique em **Interpretar avaliação**.
3. Confira as questões na prévia. Revise enunciados, alternativas, gabaritos, imagens e notas. Uma questão sem valor informado começa com zero. Corrija qualquer gabarito provisório.
4. Mantenha **Criar também um questionário oculto** marcado, escolha a categoria, confirme que revisou o conteúdo e clique em **Importar avaliação revisada**. O Moodle abre o editor da nova prova. Com a opção desmarcada, as questões vão apenas para a categoria escolhida.
5. Confira a lista no editor e torne a atividade visível no curso quando estiver pronta. O botão **Exportar prova** baixa as questões fixas em Moodle XML, incluindo os gabaritos.

### Exemplo para colar

```text
Questão 1: Qual dispositivo armazena dados temporariamente? A) Memória RAM B) Disco rígido Gabarito: A
Questão 2: Explique a diferença entre memória RAM e armazenamento.
Cada questão vale 2 pontos.
```

Experimente também juntar as duas primeiras linhas com um espaço. A prévia deve mostrar duas questões, uma de múltipla escolha e uma discursiva. Os títulos numerados também funcionam sem acento, como em `questao 1` e `questao 2`. Uma referência como “descreva a questão 2 em palavras” permanece no enunciado. O reconhecimento usa o texto fornecido. PDFs digitalizados sem camada de texto exigem OCR prévio ou entrada manual.

## Ativar e demonstrar a detecção de objetos

1. Nas configurações **do questionário que será aplicado**, abra as restrições de tentativas e habilite o Proctoring. Escolha a sensibilidade de **Detecção de celulares** e **Detecção de livros** e salve. No formulário de uma nova atividade, as duas opções começam em 65%. Em provas existentes, confira o valor salvo. A criação de uma prova pelo importador e a configuração da fiscalização são operações independentes.
2. Entre como aluno em uma prova de demonstração, permita a webcam e aguarde a pré-verificação. O Moodle fornece os arquivos do detector pela mesma conexão HTTPS. A primeira abertura também exige compilação do modelo no navegador. Quando ambos os objetos estão desligados, o Moodle carrega apenas o detector facial.
3. Comece com o rosto enquadrado e sem objetos proibidos. A pré-verificação orienta o ajuste da cena. Os strikes são registrados **durante uma tentativa**.
4. Com **Detector de objetos ativo** no painel, mostre um celular ou livro à webcam, bem iluminado e em posição estável. O detector amostra no máximo uma vez a cada quatro segundos. Precisa confirmar a mesma classe em três leituras consecutivas, com posição compatível. Mantenha o objeto visível por pelo menos 12 segundos para a demonstração. O reconhecimento varia com ângulo, tamanho e iluminação.
5. O painel alerta quando identifica uma possível ocorrência. A mensagem de registro aparece após a confirmação do Moodle. Uma aparição contínua gera uma evidência com peso de três strikes. Uma nova aparição da mesma classe exige três leituras sem o objeto entre elas.

### Consultar o boletim

Como professor, abra o relatório de Proctoring do questionário e selecione o aluno. O boletim soma as ocorrências de celular e de livro e mostra o total de strikes por objetos. Abaixo do resumo, cada evidência permite conferir a imagem, a região detectada e os detalhes da tentativa. A detecção sinaliza uma ocorrência para revisão pelo professor.

Os objetos analisados aparecem **na imagem da webcam**. A captura da área de trabalho não faz parte deste detector. Para apresentar o fluxo, use uma conta de teste e uma prova de demonstração. O relatório precisa de uma tentativa com ocorrências efetivamente registradas.

## Como o fluxo foi verificado

No Edge, um professor de teste colou duas questões na mesma linha, aprovou a revisão e exportou a nova prova. O XML continha uma questão de múltipla escolha e outra discursiva. Em uma tentativa de teste, o detector processou fotografias como quadros de vídeo e o Moodle confirmou as evidências. O boletim do professor mostrou uma ocorrência de celular, uma de livro e seis strikes. A webcam física e a iluminação do local da apresentação precisam ser conferidas na pré-verificação.
