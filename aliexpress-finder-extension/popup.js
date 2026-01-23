document.addEventListener('DOMContentLoaded', function() {
  const productList = document.getElementById('productList');
  const searchBtn = document.getElementById('searchBtn');
  const loadFileBtn = document.getElementById('loadFileBtn');
  const fileInput = document.getElementById('fileInput');
  const statusDiv = document.getElementById('status');

  // Загрузка списка товаров из файла
  loadFileBtn.addEventListener('click', () => {
    fileInput.click();
  });

  fileInput.addEventListener('change', (event) => {
    const file = event.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        productList.value = e.target.result;
      };
      reader.readAsText(file);
    }
  });

  // Обработка поиска товаров
  searchBtn.addEventListener('click', async () => {
    const products = productList.value.trim().split('\n').filter(item => item.trim() !== '');
    
    if (products.length === 0) {
      updateStatus('Пожалуйста, введите список товаров для поиска', 'error');
      return;
    }

    updateStatus('Поиск товаров...', 'loading');
    
    try {
      // Открываем новую вкладку с AliExpress
      const tab = await chrome.tabs.create({ url: 'https://aliexpress.ru' });
      
      // Ждем загрузки страницы
      setTimeout(async () => {
        // Отправляем сообщение контент-скрипту с командой поиска
        try {
          await chrome.tabs.sendMessage(tab.id, {
            action: 'searchProducts',
            products: products
          });
          
          // Обновляем статус после завершения поиска
          setTimeout(() => {
            updateStatus('Поиск завершен! Результаты сохранены.', 'success');
          }, 2000);
        } catch (error) {
          console.error('Ошибка при отправке сообщения:', error);
          updateStatus('Ошибка при поиске товаров', 'error');
        }
      }, 3000); // Подождать загрузки страницы
    } catch (error) {
      console.error('Ошибка при открытии вкладки:', error);
      updateStatus('Ошибка при открытии вкладки', 'error');
    }
  });

  function updateStatus(message, type) {
    statusDiv.textContent = message;
    statusDiv.className = type;
  }

  // Слушаем сообщения от контент-скрипта
  chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
    if (request.action === 'downloadResults') {
      downloadResults(request.data);
      sendResponse({ success: true });
    }
    return true; // Для асинхронного ответа
  });
});

function downloadResults(results) {
  const csvContent = convertToCSV(results);
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  
  chrome.downloads.download({
    url: url,
    filename: 'aliexpress_results.csv',
    saveAs: true
  });
}

function convertToCSV(results) {
  const headers = ['Товар', 'Название', 'Цена', 'Ссылка'];
  const rows = [headers.join(',')];
  
  results.forEach(result => {
    result.items.forEach(item => {
      const row = [
        `"${result.query.replace(/"/g, '""')}"`,
        `"${item.title.replace(/"/g, '""')}"`,
        `"${item.price.replace(/"/g, '""')}"`,
        `"${item.link.replace(/"/g, '""')}"`
      ];
      rows.push(row.join(','));
    });
  });
  
  return '\uFEFF' + rows.join('\n'); // Добавляем BOM для правильного отображения кириллицы в Excel
}