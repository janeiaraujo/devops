# Backend configuration for Terraform state
terraform {
  required_version = ">= 1.0"
  
  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.0"
    }
  }
  
  # Configuração do backend S3 para state remoto
  # Descomente e configure após criar o bucket S3
  # backend "s3" {
  #   bucket         = "terraform-state-php-app-RANDOM"
  #   key            = "infrastructure/terraform.tfstate"
  #   region         = "us-east-1"
  #   encrypt        = true
  #   dynamodb_table = "terraform-lock-php-app"
  # }
}

# Outputs importantes
output "alb_dns_name" {
  description = "DNS name do Application Load Balancer"
  value       = aws_lb.php_app.dns_name
}

output "ecs_cluster_name" {
  description = "Nome do cluster ECS"
  value       = aws_ecs_cluster.php_app.name
}

output "ecs_service_name" {
  description = "Nome do serviço ECS"
  value       = aws_ecs_service.php_app.name
}