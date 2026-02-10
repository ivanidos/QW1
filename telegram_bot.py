#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Telegram Bot для заказа печати фотографий
"""

import logging
from telegram import Update, InlineKeyboardButton, InlineKeyboardMarkup
from telegram.ext import (
    Application,
    CommandHandler,
    MessageHandler,
    filters,
    ContextTypes,
    ConversationHandler,
    CallbackQueryHandler
)

# Включаем логирование
logging.basicConfig(
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    level=logging.INFO
)
logger = logging.getLogger(__name__)

# Определяем константы для состояний разговора
PHOTO, SIZE, QUANTITY, CONFIRMATION = range(4)

# Словарь доступных размеров печати
SIZES = {
    '9x13 см': '9x13',
    '10x15 см': '10x15',
    '13x18 см': '13x18',
    '15x20 см': '15x20',
    '20x30 см': '20x30'
}

async def start(update: Update, context: ContextTypes.DEFAULT_TYPE) -> int:
    """Отправляет приветственное сообщение и начинает процесс заказа."""
    user = update.effective_user
    await update.message.reply_html(
        f'Привет {user.mention_html()}! 👋\n\n'
        'Я бот для заказа печати фотографий. Чтобы сделать заказ, '
        'пришлите мне фотографию, которую хотите напечатать.'
    )
    return PHOTO

async def receive_photo(update: Update, context: ContextTypes.DEFAULT_TYPE) -> int:
    """Получает фотографию от пользователя и предлагает выбрать размер."""
    # Сохраняем информацию о фото
    photo_file = update.message.photo[-1]
    context.user_data['photo_id'] = photo_file.file_id
    
    # Создаем клавиатуру с выбором размера
    keyboard = [[InlineKeyboardButton(size, callback_data=size)] for size in SIZES.keys()]
    reply_markup = InlineKeyboardMarkup(keyboard)
    
    await update.message.reply_text(
        'Фотография получена! 📷\n\nТеперь выберите размер печати:',
        reply_markup=reply_markup
    )
    
    return SIZE

async def select_size(update: Update, context: ContextTypes.DEFAULT_TYPE) -> int:
    """Обрабатывает выбор размера и запрашивает количество копий."""
    query = update.callback_query
    await query.answer()
    
    # Сохраняем выбранный размер
    selected_size = query.data
    context.user_data['size'] = selected_size
    
    await query.edit_message_text(f'Вы выбрали размер: {selected_size}\n\nТеперь укажите количество копий (цифрами):')
    
    return QUANTITY

async def receive_quantity(update: Update, context: ContextTypes.DEFAULT_TYPE) -> int:
    """Получает количество копий и подтверждает заказ."""
    try:
        quantity = int(update.message.text)
        if quantity <= 0:
            raise ValueError("Количество должно быть положительным")
        
        context.user_data['quantity'] = quantity
        
        # Подготавливаем информацию о заказе для подтверждения
        size = context.user_data['size']
        photo_id = context.user_data['photo_id']
        
        confirmation_text = (
            f'Ваш заказ:\n'
            f'• Размер: {size}\n'
            f'• Количество: {quantity} шт.\n\n'
            f'Подтвердите заказ или отмените его.'
        )
        
        # Создаем клавиатуру с кнопками подтверждения
        keyboard = [
            [InlineKeyboardButton('✅ Подтвердить', callback_data='confirm')],
            [InlineKeyboardButton('❌ Отменить', callback_data='cancel')]
        ]
        reply_markup = InlineKeyboardMarkup(keyboard)
        
        await update.message.reply_text(confirmation_text, reply_markup=reply_markup)
        
        return CONFIRMATION
        
    except ValueError:
        await update.message.reply_text('Пожалуйста, введите корректное число для количества.')
        return QUANTITY

async def confirm_order(update: Update, context: ContextTypes.DEFAULT_TYPE) -> int:
    """Обрабатывает подтверждение или отмену заказа."""
    query = update.callback_query
    await query.answer()
    
    if query.data == 'confirm':
        # Получаем данные заказа
        size = context.user_data['size']
        quantity = context.user_data['quantity']
        photo_id = context.user_data['photo_id']
        
        # Отправляем сообщение об успешном заказе
        await query.edit_message_text(
            f'✅ Заказ успешно оформлен!\n\n'
            f'• Размер: {size}\n'
            f'• Количество: {quantity} шт.\n\n'
            f'Ваш заказ принят в обработку. В ближайшее время с вами свяжутся для уточнения деталей.'
        )
        
        logger.info(f"Заказ оформлен пользователем {update.effective_user.id}: размер={size}, количество={quantity}")
        
    elif query.data == 'cancel':
        await query.edit_message_text('❌ Заказ отменен.')
        logger.info(f"Заказ отменен пользователем {update.effective_user.id}")
    
    # Завершаем разговор
    return ConversationHandler.END

def main() -> None:
    """Запускает бота."""
    # Замените 'YOUR_TELEGRAM_BOT_TOKEN' на токен вашего бота
    application = Application.builder().token('YOUR_TELEGRAM_BOT_TOKEN').build()

    # Определяем разговорный обработчик для процесса заказа
    conv_handler = ConversationHandler(
        entry_points=[CommandHandler('start', start)],
        states={
            PHOTO: [MessageHandler(filters.PHOTO, receive_photo)],
            SIZE: [CallbackQueryHandler(select_size)],
            QUANTITY: [MessageHandler(filters.TEXT & ~filters.COMMAND, receive_quantity)],
            CONFIRMATION: [CallbackQueryHandler(confirm_order)]
        },
        fallbacks=[CommandHandler('cancel', lambda u, c: ConversationHandler.END)]
    )

    # Добавляем обработчик команды отмены
    application.add_handler(CommandHandler('cancel', lambda u, c: u.message.reply_text('Заказ отменен.')))

    # Добавляем обработчик разговора
    application.add_handler(conv_handler)

    # Запускаем бота
    application.run_polling()

if __name__ == '__main__':
    main()