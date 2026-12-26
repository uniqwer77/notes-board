variable "cloud_id" {
  description = "Идентификатор облака Yandex Cloud"
  type        = string
}

variable "folder_id" {
  description = "Идентификатор каталога Yandex Cloud"
  type        = string
}

variable "zone" {
  description = "Зона доступности для подсетей, ВМ и ALB"
  type        = string
  default     = "ru-central1-a"
}

variable "project_prefix" {
  description = "Префикс имён создаваемых облачных ресурсов"
  type        = string
  default     = "snownotes"
}

variable "bucket_name" {
  description = "Глобально уникальное имя бакета Yandex Object Storage для статики"
  type        = string
}

variable "repo_url" {
  description = "URL Git-репозитория приложения SnowNotes"
  type        = string
  default     = "https://github.com/uniqwer77/notes-board.git"
}

variable "repo_branch" {
  description = "Ветка Git-репозитория для деплоя на ВМ"
  type        = string
  default     = "main"
}

variable "vm_user" {
  description = "Имя пользователя на ВМ"
  type        = string
  default     = "ubuntu"
}

variable "ssh_public_key" {
  description = "Публичный SSH-ключ для доступа администратора к ВМ"
  type        = string
}

variable "vm_cores" {
  description = "Количество vCPU виртуальной машины приложения"
  type        = number
  default     = 2
}

variable "vm_memory_gb" {
  description = "Объём ОЗУ (ГБ) виртуальной машины приложения"
  type        = number
  default     = 2
}

variable "vm_disk_size_gb" {
  description = "Размер загрузочного диска ВМ (ГБ)"
  type        = number
  default     = 15
}

variable "analyzer_token" {
  description = "Секретный токен для заголовка X-Analyzer-Token между Laravel и Cloud Function"
  type        = string
  sensitive   = true
}

variable "db_name" {
  description = "Имя базы данных PostgreSQL"
  type        = string
  default     = "notes_db"
}

variable "db_user" {
  description = "Пользователь базы данных PostgreSQL"
  type        = string
  default     = "notes_user"
}

variable "db_password" {
  description = "Пароль базы данных PostgreSQL"
  type        = string
  sensitive   = true
}
