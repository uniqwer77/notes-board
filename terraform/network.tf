# ===== Виртуальная сеть (Yandex VPC) =====
resource "yandex_vpc_network" "main" {
  name        = "${var.project_prefix}-vpc"
  description = "VPC для приложения SnowNotes"
}

# NAT-шлюз для исходящего доступа приватной ВМ (Docker Hub, apt, Cloud Function)
resource "yandex_vpc_gateway" "nat" {
  name = "${var.project_prefix}-nat-gateway"

  shared_egress_gateway {}
}

resource "yandex_vpc_route_table" "private" {
  name       = "${var.project_prefix}-private-rt"
  network_id = yandex_vpc_network.main.id

  static_route {
    destination_prefix = "0.0.0.0/0"
    gateway_id         = yandex_vpc_gateway.nat.id
  }
}

# Публичная подсеть для Yandex Application Load Balancer (без NAT-таблицы)
resource "yandex_vpc_subnet" "public" {
  name           = "${var.project_prefix}-public-subnet"
  zone           = var.zone
  network_id     = yandex_vpc_network.main.id
  v4_cidr_blocks = ["10.10.1.0/24"]
}

# Приватная подсеть для ВМ приложения (без публичного IP, выход наружу через NAT)
resource "yandex_vpc_subnet" "private" {
  name           = "${var.project_prefix}-private-subnet"
  zone           = var.zone
  network_id     = yandex_vpc_network.main.id
  v4_cidr_blocks = ["10.10.2.0/24"]
  route_table_id = yandex_vpc_route_table.private.id
}

# ===== Группы безопасности (Security Groups) =====

# SG для Application Load Balancer
resource "yandex_vpc_security_group" "alb" {
  name        = "${var.project_prefix}-sg-alb"
  description = "Правила трафика для Yandex Application Load Balancer"
  network_id  = yandex_vpc_network.main.id

  ingress {
    description    = "Входящий HTTP-трафик пользователей"
    protocol       = "TCP"
    port           = 80
    v4_cidr_blocks = ["0.0.0.0/0"]
  }

  ingress {
    description    = "Входящий HTTPS-трафик пользователей"
    protocol       = "TCP"
    port           = 443
    v4_cidr_blocks = ["0.0.0.0/0"]
  }

  ingress {
    description       = "Служебные проверки состояния узлов ALB от Yandex Cloud"
    protocol          = "TCP"
    port              = 30080
    predefined_target = "loadbalancer_healthchecks"
  }

  egress {
    description    = "Исходящий трафик к бэкендам и служебным узлам"
    protocol       = "ANY"
    from_port      = 0
    to_port        = 65535
    v4_cidr_blocks = ["0.0.0.0/0"]
  }
}

# SG для ВМ приложения (порт 80 открыт ТОЛЬКО от sg-alb; 22, 5432, 9000 закрыты)
resource "yandex_vpc_security_group" "app" {
  name        = "${var.project_prefix}-sg-app"
  description = "Правила трафика для приватной ВМ приложения SnowNotes"
  network_id  = yandex_vpc_network.main.id

  ingress {
    description       = "HTTP от Application Load Balancer"
    protocol          = "TCP"
    port              = 80
    security_group_id = yandex_vpc_security_group.alb.id
  }

  egress {
    description    = "Исходящий трафик через NAT (Docker, apt, Cloud Function)"
    protocol       = "ANY"
    from_port      = 0
    to_port        = 65535
    v4_cidr_blocks = ["0.0.0.0/0"]
  }
}
