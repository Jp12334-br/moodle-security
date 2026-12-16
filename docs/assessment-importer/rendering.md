# Renderização e importação

O professor pode usar **Exportar prova** na página do questionário, no editor de questões, nas configurações da atividade existente e na preparação do Safe Exam Browser. O arquivo Moodle XML inclui gabaritos e exige permissão para gerenciar o questionário e visualizar as questões.

O renderer PHP transforma a representação em prévia e XML usando elementos HTML predefinidos. Todo texto fora da sintaxe de edição é escapado. `[b]` e `[i]` marcam estilo, `[list]` inicia item e `[caption]` inicia legenda. Uma imagem ocupa uma linha própria no formato `[[img:identificador]]`. A prévia resolve o URL do rascunho. O XML incorpora os mesmos arquivos com base64 e referências `@@PLUGINFILE@@`.

O Moodle grava as questões pelo importador XML e gerencia os arquivos. O texto em **conteúdo compartilhado** é incluído em cada questão. Múltipla seleção reparte igualmente a nota entre as opções corretas e usa fração negativa para uma escolha incorreta. Se o Moodle não oferecer fração igual para a quantidade de opções selecionadas, a revisão solicita ajuste. A criação do quiz e a importação compartilham a transação do banco.
