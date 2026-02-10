import os
import logging
from telegram import Update
from telegram.ext import Application, CommandHandler, MessageHandler, filters, ContextTypes
from PIL import Image
import requests
from dotenv import load_dotenv
import asyncio

# Загрузка переменных окружения
load_dotenv()

# Настройка логирования
logging.basicConfig(
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    level=logging.INFO
)
logger = logging.getLogger(__name__)

# Получение конфигурации из переменных окружения
TELEGRAM_BOT_TOKEN = os.getenv('TELEGRAM_BOT_TOKEN')
PHOTO_UPLOAD_DIR = os.getenv('PHOTO_UPLOAD_DIR', './photos')
MAX_PHOTO_SIZE = int(os.getenv('MAX_PHOTO_SIZE', 10485760))  # 10MB по умолчанию
ALLOWED_USERS = os.getenv('ALLOWED_USERS', '')
if ALLOWED_USERS:
    ALLOWED_USERS = [int(uid.strip()) for uid in ALLOWED_USERS.split(',')]
else:
    ALLOWED_USERS = []

# Создание директории для загрузки фото при необходимости
os.makedirs(PHOTO_UPLOAD_DIR, exist_ok=True)


class PhotoPrintBot:
    def __init__(self):
        self.photo_queue = {}  # Словарь для хранения фото пользователей
        
    async def start(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Обработка команды /start"""
        welcome_message = (
            "📸 Добро пожаловать в бот для заказа печати фотографий!\n\n"
            "Просто отправьте мне фото, и я сохраню его для последующей печати.\n"
            "Доступные команды:\n"
            "/start - Начать работу с ботом\n"
            "/help - Показать справку\n"
            "/queue - Показать количество ваших фото в очереди на печать\n"
            "/print - Подтвердить заказ печати всех фото"
        )
        
        await update.message.reply_text(welcome_message)
        
    async def help_command(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Обработка команды /help"""
        help_message = (
            "📖 Справка по использованию бота:\n\n"
            "1. Отправьте фото в чат - оно будет добавлено в очередь на печать\n"
            "2. Используйте /queue чтобы посмотреть сколько фото вы отправили\n"
            "3. Используйте /print чтобы подтвердить заказ печати всех ваших фото\n"
            "4. Используйте /cancel чтобы отменить последнее фото или всю очередь\n\n"
            "Максимальный размер фото: {} МБ".format(MAX_PHOTO_SIZE // (1024 * 1024))
        )
        
        await update.message.reply_text(help_message)
        
    async def handle_photo(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Обработка полученного фото"""
        user_id = update.effective_user.id
        
        # Проверка разрешенных пользователей
        if ALLOWED_USERS and user_id not in ALLOWED_USERS:
            await update.message.reply_text("❌ У вас нет доступа к этому боту.")
            return
            
        # Получение самого большого размера фото
        photo = update.message.photo[-1]
        
        # Проверка размера файла
        file = await context.bot.get_file(photo.file_id)
        if file.file_size > MAX_PHOTO_SIZE:
            await update.message.reply_text(f"⚠️ Файл слишком большой. Максимальный размер: {MAX_PHOTO_SIZE // (1024 * 1024)} МБ")
            return
            
        # Создание имени файла
        filename = f"{user_id}_{photo.file_unique_id}.jpg"
        filepath = os.path.join(PHOTO_UPLOAD_DIR, filename)
        
        # Загрузка фото
        try:
            await file.download_to_drive(filepath)
            
            # Проверка, что файл действительно является изображением
            try:
                with Image.open(filepath) as img:
                    img.verify()
            except Exception:
                os.remove(filepath)  # Удаление поврежденного файла
                await update.message.reply_text("⚠️ Не удалось обработать изображение. Пожалуйста, отправьте другое фото.")
                return
                
            # Восстановление изображения после проверки
            with Image.open(filepath) as img:
                rgb_img = img.convert('RGB')
                rgb_img.save(filepath, 'JPEG')
                
            # Добавление фото в очередь пользователя
            if user_id not in self.photo_queue:
                self.photo_queue[user_id] = []
            self.photo_queue[user_id].append({
                'filename': filename,
                'filepath': filepath,
                'size': file.file_size
            })
            
            await update.message.reply_text(f"✅ Фото успешно добавлено в очередь на печать! Размер: {file.file_size} байт")
            
        except Exception as e:
            logger.error(f"Ошибка при загрузке фото: {e}")
            await update.message.reply_text("❌ Произошла ошибка при сохранении фото. Попробуйте еще раз.")
            
    async def show_queue(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Показать количество фото в очереди пользователя"""
        user_id = update.effective_user.id
        
        if user_id not in self.photo_queue or len(self.photo_queue[user_id]) == 0:
            await update.message.reply_text("📭 Ваша очередь на печать пуста.")
        else:
            count = len(self.photo_queue[user_id])
            total_size = sum(photo['size'] for photo in self.photo_queue[user_id])
            await update.message.reply_text(f"📋 У вас {count} фото в очереди на печать. Общий размер: {total_size} байт")
            
    async def print_order(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Подтверждение заказа печати"""
        user_id = update.effective_user.id
        
        if user_id not in self.photo_queue or len(self.photo_queue[user_id]) == 0:
            await update.message.reply_text("📭 Ваша очередь на печать пуста. Отправьте сначала фото.")
            return
            
        count = len(self.photo_queue[user_id])
        await update.message.reply_text(f"✅ Заказ на печать {count} фото подтвержден! Фото будут напечатаны в ближайшее время.")
        
        # Здесь можно добавить дополнительную логику для передачи заказа в систему печати
        logger.info(f"User {user_id} confirmed printing order for {count} photos")
        
        # Очистка очереди после подтверждения печати
        self.photo_queue[user_id] = []
        
    async def cancel_order(self, update: Update, context: ContextTypes.DEFAULT_TYPE):
        """Отмена заказа - удаление последнего фото или всей очереди"""
        user_id = update.effective_user.id
        
        if user_id not in self.photo_queue or len(self.photo_queue[user_id]) == 0:
            await update.message.reply_text("📭 Нечего отменять - ваша очередь пуста.")
            return
            
        if len(self.photo_queue[user_id]) == 1:
            # Удаление единственного фото
            photo_data = self.photo_queue[user_id][0]
            if os.path.exists(photo_data['filepath']):
                os.remove(photo_data['filepath'])
            del self.photo_queue[user_id]
            await update.message.reply_text("❌ Последнее фото удалено из очереди.")
        else:
            # Предложение удалить все фото
            await update.message.reply_text(
                f"У вас {len(self.photo_queue[user_id])} фото в очереди. "
                "Используйте /cancel снова для удаления всех фото из очереди."
            )
            # В реальной реализации можно использовать inline-кнопки для подтверждения


def main():
    """Запуск бота"""
    if not TELEGRAM_BOT_TOKEN:
        logger.error("TELEGRAM_BOT_TOKEN не установлен в переменных окружения")
        return
        
    # Создание экземпляра бота
    bot = PhotoPrintBot()
    
    # Создание приложения
    application = Application.builder().token(TELEGRAM_BOT_TOKEN).build()
    
    # Регистрация обработчиков
    application.add_handler(CommandHandler("start", bot.start))
    application.add_handler(CommandHandler("help", bot.help_command))
    application.add_handler(CommandHandler("queue", bot.show_queue))
    application.add_handler(CommandHandler("print", bot.print_order))
    application.add_handler(CommandHandler("cancel", bot.cancel_order))
    
    # Обработчик фото
    application.add_handler(MessageHandler(filters.PHOTO, bot.handle_photo))
    
    # Запуск бота
    logger.info("Запуск бота для печати фото...")
    application.run_polling()


if __name__ == '__main__':
    main()