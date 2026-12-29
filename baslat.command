#!/bin/bash
# ARBEN AUTO — Mac'te yerel olarak çalıştır (çift tıklayın)
cd "$(dirname "$0")"
if ! command -v php >/dev/null 2>&1; then
  echo "PHP bulunamadı. Önce Terminal'de şunu çalıştırın:"
  echo "  brew install php"
  echo "(Homebrew yoksa: https://brew.sh adresindeki tek satırlık komutla kurun.)"
  read -n 1 -s -r -p "Kapatmak için bir tuşa basın..."
  exit 1
fi
PORT=8000
echo "ARBEN AUTO çalışıyor:"
echo "  Müşteri ekranı : http://localhost:$PORT"
echo "  Yönetici paneli: http://localhost:$PORT/admin/   (giriş bilgileri config.php içinde)"
echo "Durdurmak için bu pencereyi kapatın veya Ctrl+C'ye basın."
( sleep 1; open "http://localhost:$PORT" ) &
php -S localhost:$PORT -t .
