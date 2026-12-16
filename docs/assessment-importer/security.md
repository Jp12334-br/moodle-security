# Segurança e privacidade

O Moodle verifica sessão, sesskey, permissões do banco, categoria e permissões do curso para criar atividades. Rascunhos pertencem ao usuário, têm referência na sessão por banco e validade funcional de quatro horas. O cron do núcleo administra rascunhos abandonados. O PDF passa pela verificação MIME, assinatura, limite e antivírus configurado no Moodle. O motor valida e processa o PDF num subprocesso com timeout. O contêiner tem limites de recursos, raiz somente leitura e usuário sem privilégios.

O motor valida o segredo antes de ler o corpo. Os dados ficam em memória, e arquivos temporários do Moodle usam diretórios por requisição. Use TLS em comunicação fora da rede privada. A interface informa que o modelo configurado pode receber trechos autorizados. O projeto não usa avaliações para treinamento. A organização deve vincular o provedor a termos compatíveis com sua política de retenção e de uso de dados.
