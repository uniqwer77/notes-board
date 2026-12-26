# ===== Целевая группа (Target Group) =====
resource "yandex_alb_target_group" "app" {
  name = "${var.project_prefix}-tg"

  target {
    subnet_id  = yandex_vpc_subnet.private.id
    ip_address = yandex_compute_instance.app.network_interface[0].ip_address
  }
}

# ===== Группа бэкендов (Backend Group) с проверкой /health =====
resource "yandex_alb_backend_group" "app" {
  name = "${var.project_prefix}-bg"

  http_backend {
    name             = "app-backend"
    weight           = 1
    port             = 80
    target_group_ids = [yandex_alb_target_group.app.id]

    healthcheck {
      timeout             = "2s"
      interval            = "5s"
      healthy_threshold   = 2
      unhealthy_threshold = 2
      healthcheck_port    = 80

      http_healthcheck {
        path = "/health"
      }
    }
  }
}

# ===== HTTP-роутер и виртуальный хост =====
resource "yandex_alb_http_router" "app" {
  name = "${var.project_prefix}-router"
}

resource "yandex_alb_virtual_host" "app" {
  name           = "${var.project_prefix}-vhost"
  http_router_id = yandex_alb_http_router.app.id
  authority      = ["*"]

  route {
    name = "app-route"

    http_route {
      http_match {
        path {
          prefix = "/"
        }
      }

      http_route_action {
        backend_group_id = yandex_alb_backend_group.app.id
        timeout          = "60s"
      }
    }
  }
}

# ===== Yandex Application Load Balancer (L7) =====
resource "yandex_alb_load_balancer" "app" {
  name               = "${var.project_prefix}-alb"
  network_id         = yandex_vpc_network.main.id
  security_group_ids = [yandex_vpc_security_group.alb.id]

  allocation_policy {
    location {
      zone_id   = var.zone
      subnet_id = yandex_vpc_subnet.public.id
    }
  }

  listener {
    name = "http-listener"

    endpoint {
      address {
        external_ipv4_address {}
      }
      ports = [80]
    }

    http {
      handler {
        http_router_id = yandex_alb_http_router.app.id
      }
    }
  }
}
