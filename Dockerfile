# Dockerfile otimizado para aplicação PHP
# Multi-stage build para segurança e eficiência
# Utiliza imagem oficial do PHP e executa como usuário não-root

# Etapa 1: Build da aplicação (se necessário)
FROM php:8.3-cli-alpine AS builder
WORKDIR /app
# Copia apenas os arquivos necessários para a aplicação
COPY index.php .
# Adicione comandos de build aqui se sua aplicação precisar (ex: composer install)

# Etapa 2: Imagem final, segura e enxuta
FROM php:8.3-cli-alpine AS runtime
WORKDIR /app

# Copia os arquivos da aplicação do stage anterior
COPY --from=builder /app/index.php ./

# Cria usuário não-root para execução (Alpine usa adduser)
RUN adduser -D -s /bin/sh appuser
USER appuser

# Expõe porta padrão (ajuste conforme sua aplicação)
EXPOSE 8080

# Comando de inicialização (ajuste conforme sua aplicação)
CMD ["php", "-S", "0.0.0.0:8080", "index.php"]

# Comentários:
# - Multi-stage build permite adicionar etapas de build sem deixar dependências extras na imagem final.
# - Usuário não-root aumenta a segurança em produção.
# - Imagem oficial do PHP garante atualizações e suporte.