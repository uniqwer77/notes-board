# Аутентификация выполняется через переменные окружения:
#   YC_TOKEN=<IAM-токен>
# или
#   YC_SERVICE_ACCOUNT_KEY_FILE=<путь к authorized_key.json>
# Секреты и ключи никогда не хранятся в коде Terraform.

provider "yandex" {
  cloud_id  = var.cloud_id
  folder_id = var.folder_id
  zone      = var.zone
}
