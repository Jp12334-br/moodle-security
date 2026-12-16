# Imagens e layout

O serviço usa caixas de PDFPlumber e renderiza recortes PNG com PDFium. A geometria preserva a ordem de leitura, com uma heurística conservadora para duas colunas. Raster, curvas, retângulos e segmentos podem gerar recortes. A proximidade e a sequência orientam a associação ao enunciado, à alternativa e à legenda. Cabeçalhos e rodapés idênticos em várias páginas e números nas margens são filtrados.

A prévia mantém a galeria das imagens sem vínculo seguro. O professor move o código da imagem para o bloco apropriado, insere legendas, fornece texto alternativo e pode adicionar PNG ou JPEG. Imagens excedentes ou não renderizáveis geram aviso com referência de origem. Diagramas complexos, PDFs digitalizados e layouts rotacionados podem exigir reposicionamento ou transcrição.
