# ===== Образ Ubuntu 24.04 LTS =====
data "yandex_compute_image" "ubuntu" {
  family = "ubuntu-2404-lts"
}

# ===== ВМ приложения SnowNotes в приватной подсети (без публичного IP) =====
resource "yandex_compute_instance" "app" {
  name        = "${var.project_prefix}-app"
  hostname    = "${var.project_prefix}-app"
  description = "Приватная ВМ с Docker (Nginx + PHP-FPM Laravel + PostgreSQL)"
  zone        = var.zone
  platform_id = "standard-v3"

  resources {
    cores         = var.vm_cores
    memory        = var.vm_memory_gb
    core_fraction = 20
  }

  boot_disk {
    initialize_params {
      image_id = data.yandex_compute_image.ubuntu.id
      size     = var.vm_disk_size_gb
      type     = "network-hdd"
    }
  }

  network_interface {
    subnet_id          = yandex_vpc_subnet.private.id
    nat                = false
    security_group_ids = [yandex_vpc_security_group.app.id]
  }

  metadata = {
    user-data = templatefile("${path.module}/templates/cloud-init.yaml.tftpl", {
      vm_user             = var.vm_user
      ssh_public_key      = trimspace(var.ssh_public_key)
      repo_url            = var.repo_url
      repo_branch         = var.repo_branch
      asset_url           = "https://storage.yandexcloud.net/${yandex_storage_bucket.static.bucket}"
      note_analyzer_url   = "https://functions.yandexcloud.net/${yandex_function.note_analyzer.id}"
      note_analyzer_token = var.analyzer_token
      db_name             = var.db_name
      db_user             = var.db_user
      db_password         = var.db_password
    })
  }

  depends_on = [
    yandex_vpc_route_table.private,
    yandex_storage_object.static_assets,
    yandex_function_iam_binding.note_analyzer_public,
  ]
}
