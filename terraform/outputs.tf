output "alb_public_ip" {
  description = "Публичный IPv4-адрес Application Load Balancer"
  value       = yandex_alb_load_balancer.app.listener[0].endpoint[0].address[0].external_ipv4_address[0].address
}

output "app_url" {
  description = "URL приложения SnowNotes через балансировщик"
  value       = "http://${yandex_alb_load_balancer.app.listener[0].endpoint[0].address[0].external_ipv4_address[0].address}/notes"
}

output "static_bucket_url" {
  description = "Базовый URL бакета статики в Yandex Object Storage"
  value       = "https://storage.yandexcloud.net/${yandex_storage_bucket.static.bucket}"
}

output "cloud_function_url" {
  description = "HTTPS URL Yandex Cloud Function для анализа заметок"
  value       = "https://functions.yandexcloud.net/${yandex_function.note_analyzer.id}"
}

output "vm_internal_ip" {
  description = "Внутренний IPv4-адрес приватной ВМ приложения"
  value       = yandex_compute_instance.app.network_interface[0].ip_address
}
