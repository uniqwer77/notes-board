# ===== Упаковка исходников Yandex Cloud Function =====
data "archive_file" "note_analyzer" {
  type        = "zip"
  source_dir  = "${path.module}/../functions/note-analyzer"
  output_path = "${path.module}/.build/note-analyzer.zip"
}

# ===== Serverless: Yandex Cloud Function для анализа текста заметок =====
resource "yandex_function" "note_analyzer" {
  name               = "${var.project_prefix}-note-analyzer"
  description        = "Анализ текста заметок SnowNotes (word_count, reading_time_sec, tags)"
  runtime            = "python312"
  entrypoint         = "index.handler"
  memory             = 128
  execution_timeout  = "5"
  user_hash          = data.archive_file.note_analyzer.output_base64sha256

  environment = {
    ANALYZER_TOKEN = var.analyzer_token
  }

  content {
    zip_filename = data.archive_file.note_analyzer.output_path
  }
}

# HTTPS-вызов разрешён, доступ дополнительно защищён заголовком X-Analyzer-Token
resource "yandex_function_iam_binding" "note_analyzer_public" {
  function_id = yandex_function.note_analyzer.id
  role        = "functions.functionInvoker"
  members     = ["system:allUsers"]
}
