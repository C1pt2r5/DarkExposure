terraform {
  required_providers {
    darkexposure = {
      source  = "darkexposure/darkexposure"
      version = "1.0.0"
    }
  }
}

provider "darkexposure" {
  api_key    = var.darkexposure_api_key
  base_url   = var.darkexposure_base_url
}

# Variables
variable "darkexposure_api_key" {
  description = "DarkExposure API Key"
  type        = string
  sensitive   = true
}

variable "darkexposure_base_url" {
  description = "DarkExposure API Base URL"
  type        = string
  default     = "https://api.darkexposure.io/api/v1"
}

# Example Resources

resource "darkexposure_target" "domain" {
  name     = "example.com"
  type     = "domain"
  value    = "example.com"
  keywords = ["password", "leak", "database"]
}

resource "darkexposure_target" "email" {
  name  = "Admin Email"
  type  = "email"
  value = "admin@example.com"
}

resource "darkexposure_webhook" "slack" {
  name   = "Slack Notifications"
  url    = "https://hooks.slack.com/services/XXX/YYY/ZZZ"
  events = ["leak.created", "leak.confirmed", "target.compromised"]
}

resource "darkexposure_webhook" "custom" {
  name    = "Custom Integration"
  url     = "https://api.example.com/webhook/darkexposure"
  events  = ["leak.created", "leak.confirmed", "leak.resolved"]
  headers = {
    "X-Custom-Header" = "custom-value"
  }
}

# Outputs
output "target_domain_id" {
  value = darkexposure_target.domain.id
}

output "webhook_slack_id" {
  value = darkexposure_webhook.slack.id
}