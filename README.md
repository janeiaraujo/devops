# Modernização de Pipeline DevOps - Relatório Técnico

## Introdução

Este projeto representa minha abordagem para modernizar o pipeline de deploy de uma aplicação PHP legada, transformando um processo manual e arriscado em uma esteira automatizada, segura e escalável. Minha estratégia foi focar na criação de uma base sólida que permita deploys frequentes e confiáveis.

## Aplicação de Exemplo

Para demonstrar as práticas implementadas, criei uma aplicação PHP funcional (`index.php`) que inclui:
- Dashboard web com métricas em tempo real do sistema
- Endpoint `/health` para health checks automatizados
- Informações de diagnóstico (versão PHP, uso de memória, uptime)

Essa aplicação simula cenários reais de monitoramento que encontraríamos em produção.

## Etapa 1: Containerização - Minha Abordagem

### Decisões Técnicas do Dockerfile

Optei por um **multi-stage build** por três motivos principais:

1. **Segurança**: A imagem final contém apenas o que é necessário para executar a aplicação
2. **Performance**: Imagens menores significam deploys mais rápidos
3. **Separação de responsabilidades**: Build e runtime são ambientes distintos

```dockerfile
FROM php:8.3-cli-alpine AS builder  # Etapa de build
FROM php:8.3-cli-alpine AS runtime  # Imagem final
```

**Por que Alpine Linux?**
- Imagem base de apenas ~5MB vs ~400MB das distribuições completas
- Menor superfície de ataque (menos pacotes = menos vulnerabilidades)
- Startup mais rápido dos containers

**Segurança como prioridade:**
```dockerfile
RUN adduser -D -s /bin/sh appuser  # Usuário não-root
USER appuser                       # Execução sem privilégios
```

Executar como root em containers é uma falha crítica de segurança. Minha implementação garante que, mesmo se houver uma brecha na aplicação, o atacante não terá privilégios administrativos.

## Etapa 2: Pipelines CI/CD - Separação de Responsabilidades

### Arquitetura de Pipelines

Implementei **dois pipelines separados** seguindo as melhores práticas de DevOps:

**1. Pipeline de Aplicação (`main.yml`):**
```yaml
Triggers: Push/PR (exceto infra/*)
Jobs:
  - Build & Push Docker Image
  - Security Scan (Trivy)
  - Deploy to ECS (apenas main branch)
```

**2. Pipeline de Infraestrutura (`infrastructure.yml`):**
```yaml
Triggers: Push/PR em infra/**
Jobs:
  - Terraform Validate & Plan
  - Terraform Apply (apenas main + aprovação manual)
```

### Por que essa separação?

**Vantagens:**
1. **Deploys independentes**: Mudanças na app não recriam infraestrutura
2. **Segurança**: Infraestrutura requer aprovação manual (environment: production)
3. **Performance**: Pipelines executam apenas quando necessário (paths filter)
4. **Auditoria**: Histórico separado de mudanças de código vs infraestrutura

### Justificativa das Escolhas

**Por que Trivy para análise de vulnerabilidades?**
- Gratuito e open-source
- Integração nativa com GitHub Actions
- Detecta vulnerabilidades tanto no OS quanto nas dependências
- Base de dados sempre atualizada

**Estratégia de versionamento:**
Utilizei tags `latest` para simplicidade neste exemplo, mas em produção implementaria:
- Tags semânticas (v1.2.3)
- Tags por commit SHA
- Tags por ambiente (staging, production)

## Etapa 3: Infraestrutura como Código

### Por que escolhi ECS/Fargate ao invés de EKS?

Após analisar o cenário da empresa (equipe com processo manual atual, necessidade de simplicidade operacional), **ECS com Fargate** foi minha escolha pelos seguintes motivos:

**Vantagens do ECS/Fargate:**
1. **Simplicidade operacional**: Menor curva de aprendizado para a equipe
2. **Serverless**: Sem necessidade de gerenciar nodes EC2
3. **Custo otimizado**: Paga apenas pelos recursos consumidos pelos containers
4. **Integração nativa AWS**: CloudWatch, ALB, IAM funcionam nativamente
5. **Manutenção reduzida**: AWS gerencia toda a infraestrutura subjacente

**Trade-offs considerados:**
- **Flexibilidade**: Menos opções de deployment avançadas que Kubernetes
- **Vendor lock-in**: Solução específica da AWS
- **Limitações de rede**: Algumas restrições em comparação ao Kubernetes

**Por que essa escolha faz sentido:**
Para uma equipe saindo de deploys manuais, ECS/Fargate oferece o equilíbrio ideal entre modernização e simplicidade. A redução de complexidade operacional permite foco no desenvolvimento da aplicação.

### Arquitetura da Infraestrutura

```
Internet → ALB → ECS Service → Fargate Tasks (2 replicas)
```

**Decisões de design:**
- **2 replicas**: Garante alta disponibilidade sem over-provisioning
- **Application Load Balancer**: Distribuição de tráfego com health checks
- **Fargate**: 256 CPU / 512 MB RAM (otimizado para aplicação PHP simples)
- **Health check personalizado**: Utiliza endpoint `/health` da aplicação
- **CloudWatch Logs**: Centralizacão de logs com retenção de 7 dias

### Continuous Deployment Implementado

**Pipeline de Aplicação já inclui CD completo:**

```yaml
deploy:
  needs: build-and-push
  environment: production  # Requer aprovação manual
  steps:
    - Update ECS task definition com nova imagem
    - Deploy to ECS com rollback automático
    - Wait for service stability
    - Verification health checks
```

**Recursos implementados:**
- **Versionamento semântico**: Tags automáticas por branch/SHA
- **Cache Docker**: Build layers otimizados com GitHub Actions cache
- **Security scanning**: Trivy integrado com GitHub Security tab
- **Blue/Green deploy**: ECS service updates com zero downtime
- **Rollback automático**: Se health checks falharem

**Terraform State Management:**
- **Backend S3**: State remoto seguro (configurar após primeira execução)
- **State locking**: DynamoDB previne conflitos
- **Outputs**: ALB DNS, cluster info para outros sistemas

## Etapa 4: Estratégia de Observabilidade

### Stack de Monitoramento Proposta

Minha escolha de ferramentas foi baseada na experiência com aplicações PHP em produção:

**1. Prometheus + Grafana**
- **Por quê**: Métricas de infraestrutura e aplicação em tempo real
- **Métricas coletadas**: CPU, memória, latência, throughput
- **Alertas**: Baseados em thresholds e tendências

**2. ELK Stack (Elasticsearch, Logstash, Kibana)**
- **Por quê**: Logs centralizados e análise de padrões
- **Benefícios**: Debugging de issues, análise de comportamento de usuários
- **Estrutura de logs**: JSON estruturado para facilitar queries

**3. AWS CloudWatch**
- **Por quê**: Integração nativa com EKS e ALB
- **Uso**: Métricas de infraestrutura AWS, billing alerts

**4. APM (Application Performance Monitoring)**
- **Ferramenta sugerida**: New Relic ou Datadog
- **Por quê**: Visibilidade em nível de código, traces distribuídos

### Dashboard de Saúde do Serviço - Top 3 Métricas

Baseado em minha experiência com incidentes em produção, priorizaria:

**1. Availability (SLA)**
```
Métrica: (Successful requests / Total requests) * 100
Threshold: > 99.5%
Por quê: Impacto direto na experiência do usuário
```

**2. Response Time (Performance)**
```
Métrica: P95 response time
Threshold: < 500ms
Por quê: Performance percebida pelo usuário
```

**3. Error Rate (Qualidade)**
```
Métrica: (5xx errors / Total requests) * 100
Threshold: < 0.1%
Por quê: Indicador de problemas na aplicação ou infraestrutura
```

### Alertas e Escalação

**Alertas Críticos** (PagerDuty):
- Availability < 99%
- Error rate > 1%
- P95 response time > 2s

**Alertas de Warning** (Slack):
- CPU > 80% por 5 minutos
- Memória > 85%
- Disk space < 20%

## Conclusão

Esta solução resolve os principais problemas identificados:

✅ **Deploy manual → Pipeline automatizado**
✅ **Instabilidade → Health checks e rollbacks automáticos**
✅ **Ambientes divergentes → Containers padronizados**
✅ **Semanas para deploy → Minutos com CD**

A arquitetura proposta é evolutiva - começamos com o básico e podemos adicionar service mesh, múltiplos ambientes, e features avançadas conforme a necessidade.

## Configuração dos Pipelines

### Secrets necessários no GitHub:

**Para Docker Hub:**
- `DOCKERHUB_USERNAME`: seu usuário Docker Hub
- `DOCKERHUB_TOKEN`: token de acesso Docker Hub

**Para AWS:**
- `AWS_ACCESS_KEY_ID`: chave de acesso AWS
- `AWS_SECRET_ACCESS_KEY`: chave secreta AWS
- `TF_VAR_VPC_ID`: ID da VPC onde implantar
- `TF_VAR_SUBNET_IDS`: Lista de subnets (formato: ["subnet-xxx","subnet-yyy"])

### Primeira execução:

1. **Configure os secrets** no repositório GitHub
2. **Execute pipeline de infraestrutura** manualmente para criar recursos
3. **Pipeline de aplicação** executará automaticamente a cada push

### Environments:

Configurei **environment "production"** que requer:
- Aprovação manual para deploys
- Proteção da branch main
- Logs de auditoria completos

O investimento inicial em DevOps permitirá que a equipe foque no desenvolvimento de features ao invés de firefighting em produção.