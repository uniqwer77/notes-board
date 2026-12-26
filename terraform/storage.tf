# ===== Сервисный аккаунт для управления бакетом Object Storage =====
resource "yandex_iam_service_account" "storage" {
  name        = "${var.project_prefix}-storage-sa"
  description = "Сервисный аккаунт для публикации статики SnowNotes в Object Storage"
}

resource "yandex_resourcemanager_folder_iam_member" "storage_editor" {
  folder_id = var.folder_id
  role      = "storage.editor"
  member    = "serviceAccount:${yandex_iam_service_account.storage.id}"
}

resource "yandex_iam_service_account_static_access_key" "storage" {
  service_account_id = yandex_iam_service_account.storage.id
  description        = "Статический ключ доступа для загрузки статики из Terraform"
}

# ===== Бакет Yandex Object Storage для публичной статики =====
resource "yandex_storage_bucket" "static" {
  bucket     = var.bucket_name
  access_key = yandex_iam_service_account_static_access_key.storage.access_key
  secret_key = yandex_iam_service_account_static_access_key.storage.secret_key
  max_size   = 1073741824 # 1 ГБ

  # Принцип минимальных привилегий: чтение объектов открыто, листинг и настройки закрыты
  anonymous_access_flags {
    read        = true
    list        = false
    config_read = false
  }

  depends_on = [yandex_resourcemanager_folder_iam_member.storage_editor]
}

# ===== Публикация статических файлов из app/public/static/ с явными MIME-типами =====
locals {
  static_dir   = "${path.module}/../app/public/static"
  static_files = fileset(local.static_dir, "**/*")

  mime_types = {
    css   = "text/css"
    js    = "text/javascript"
    svg   = "image/svg+xml"
    png   = "image/png"
    jpg   = "image/jpeg"
    jpeg  = "image/jpeg"
    webp  = "image/webp"
    woff  = "font/woff"
    woff2 = "font/woff2"
    ico   = "image/x-icon"
  }
}

resource "yandex_storage_object" "static_assets" {
  for_each = local.static_files

  bucket     = yandex_storage_bucket.static.bucket
  access_key = yandex_iam_service_account_static_access_key.storage.access_key
  secret_key = yandex_iam_service_account_static_access_key.storage.secret_key

  key    = "static/${each.value}"
  source = "${local.static_dir}/${each.value}"

  content_type = lookup(
    local.mime_types,
    lower(element(split(".", each.value), length(split(".", each.value)) - 1)),
    "application/octet-stream"
  )

  source_hash = filemd5("${local.static_dir}/${each.value}")
}
