// Ожидаем сообщения от popup.js
chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
  if (request.action === 'searchProducts') {
    searchProducts(request.products).then(results => {
      // Отправляем результаты обратно в popup для сохранения
      chrome.runtime.sendMessage({
        action: 'downloadResults',
        data: results
      }).catch(error => {
        console.error('Ошибка при отправке результатов:', error);
      });
      
      sendResponse({ success: true });
    }).catch(error => {
      console.error('Ошибка при поиске товаров:', error);
      sendResponse({ success: false, error: error.message });
    });
    
    return true; // Для асинхронного ответа
  }
});

async function searchProducts(products) {
  const results = [];
  
  for (const product of products) {
    if (!product.trim()) continue;
    
    try {
      // Выполняем поиск для каждого товара
      const searchResults = await searchSingleProduct(product.trim());
      results.push({
        query: product.trim(),
        items: searchResults
      });
      
      // Небольшая задержка между запросами, чтобы не быть заблокированным
      await new Promise(resolve => setTimeout(resolve, 2000));
    } catch (error) {
      console.error(`Ошибка при поиске ${product}:`, error);
      results.push({
        query: product.trim(),
        items: []
      });
    }
  }
  
  return results;
}

async function searchSingleProduct(query) {
  // Находим строку поиска и вводим запрос
  const searchInput = document.querySelector('input.search--searchInput--XfvAPmn');
  if (!searchInput) {
    // Если не найден один селектор, пробуем другие возможные варианты
    const inputs = document.querySelectorAll('input[type="text"]');
    for (const input of inputs) {
      if (input.placeholder && (input.placeholder.toLowerCase().includes('поиск') || input.placeholder.toLowerCase().includes('search'))) {
        searchInput = input;
        break;
      }
    }
  }
  
  if (searchInput) {
    // Очищаем поле и вводим запрос
    searchInput.value = '';
    searchInput.focus();
    
    // Имитируем ввод текста
    const event = new Event('input', { bubbles: true, cancelable: true });
    searchInput.value = query;
    searchInput.dispatchEvent(event);
    
    // Имитируем нажатие Enter
    const enterEvent = new KeyboardEvent('keydown', {
      key: 'Enter',
      keyCode: 13,
      bubbles: true
    });
    searchInput.dispatchEvent(enterEvent);
    
    // Ждем загрузки результатов поиска
    await waitForSearchResults();
    
    // Получаем результаты
    return extractSearchResults();
  } else {
    console.error('Не удалось найти поле поиска');
    return [];
  }
}

function waitForSearchResults() {
  return new Promise((resolve) => {
    // Ждем появления элементов результатов поиска
    const checkForResults = () => {
      const resultContainer = document.querySelector('.list--gallery--2VmptBk') || 
                              document.querySelector('[data-testid="listings-gallery"]') ||
                              document.querySelector('.listings-list');
                              
      if (resultContainer && resultContainer.children.length > 0) {
        resolve();
      } else {
        setTimeout(checkForResults, 1000);
      }
    };
    
    checkForResults();
  });
}

function extractSearchResults() {
  const items = [];
  
  // Находим карточки товаров
  const productCards = document.querySelectorAll('.list--gallery--2VmptBk .list-item, .list-item, [data-testid="listings-gallery"] .list-item');
  
  for (let i = 0; i < Math.min(productCards.length, 10); i++) { // Берем только первые 10 результатов
    const card = productCards[i];
    
    try {
      // Извлекаем название товара
      let titleElement = card.querySelector('.multi--titleText--n5KACxt') ||
                         card.querySelector('h3') ||
                         card.querySelector('.title') ||
                         card.querySelector('.product-title');
      
      const title = titleElement ? titleElement.textContent.trim() : 'Без названия';
      
      // Извлекаем цену
      let priceElement = card.querySelector('.price--currentPriceText--19N8YXc') ||
                         card.querySelector('.current-price') ||
                         card.querySelector('.price-current') ||
                         card.querySelector('.value');
      
      const price = priceElement ? priceElement.textContent.trim() : 'Цена не указана';
      
      // Извлекаем ссылку
      let linkElement = card.querySelector('a[href*="/item/"]') ||
                        card.querySelector('a[href*="/store/product/"]') ||
                        card.querySelector('a');
      
      let link = '';
      if (linkElement) {
        link = linkElement.href.startsWith('http') ? linkElement.href : 'https://aliexpress.ru' + linkElement.href;
      } else {
        link = 'Ссылка недоступна';
      }
      
      items.push({
        title: title,
        price: price,
        link: link
      });
    } catch (error) {
      console.error('Ошибка при извлечении данных товара:', error);
      continue;
    }
  }
  
  return items;
}