variable "vpc_id" {
  description = "ID da VPC onde o ECS será provisionado"
  type        = string
}

variable "subnet_ids" {
  description = "IDs das subnets para o cluster ECS/Fargate"
  type        = list(string)
}
