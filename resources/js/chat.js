import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Initialize Echo with Reverb
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

document.addEventListener('DOMContentLoaded', function() {
    const currentUserId = document.getElementById('current-user-id')?.value;
    const messagesContainer = document.getElementById('messages');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-input');
    const onlineUsersContainer = document.getElementById('online-users');
    const onlineCount = document.getElementById('online-count');
    const connectionStatus = document.getElementById('connection-status');

    // Scroll to bottom
    function scrollToBottom() {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Add message to chat
    function addMessage(data, isMine = false) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `flex ${isMine ? 'justify-end' : 'justify-start'}`;
        
        messageDiv.innerHTML = `
            <div class="max-w-xs lg:max-w-md">
                <div class="text-sm text-gray-600 mb-1 ${isMine ? 'text-right' : 'text-left'}">
                    ${data.user.name} • ${data.time_ago}
                </div>
                <div class="px-4 py-2 rounded-lg ${isMine ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800'}">
                    ${data.message}
                </div>
            </div>
        `;
        
        messagesContainer.appendChild(messageDiv);
        scrollToBottom();
    }

    // Update online users
    function updateOnlineUsers(users) {
        onlineUsersContainer.innerHTML = '';
        users.forEach(user => {
            const userDiv = document.createElement('div');
            userDiv.className = 'flex items-center space-x-2 p-2 bg-gray-50 rounded-lg';
            userDiv.innerHTML = `
                <span class="inline-block w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-sm text-gray-700">${user.name}</span>
            `;
            onlineUsersContainer.appendChild(userDiv);
        });
        onlineCount.textContent = users.length;
    }

    // Load online users
    async function loadOnlineUsers() {
        try {
            const response = await fetch('/chat/online-users');
            const users = await response.json();
            updateOnlineUsers(users);
        } catch (error) {
            console.error('Error loading online users:', error);
        }
    }

    // Send message
    messageForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = messageInput.value.trim();
        
        if (!message) return;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (!csrfToken) {
                console.error('CSRF token topilmadi!');
                return;
            }

            const response = await fetch('/chat/send', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken.content
                },
                body: JSON.stringify({ message: message })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            
            if (data.success) {
                addMessage(data.message, true);
                messageInput.value = '';
            } else {
                alert('Xabar yuborishda xatolik: ' + (data.message || 'Noma\'lum xato'));
            }
        } catch (error) {
            console.error('Error sending message:', error);
            alert('Xabar yuborishda xatolik yuz berdi: ' + error.message);
        }
    });

    // Listen for new messages
    window.Echo.channel('chat')
        .listen('MessageSent', (e) => {
            console.log('New message received:', e);
            addMessage(e, false);
        })
        .listen('UserStatusChanged', (e) => {
            console.log('User status changed:', e);
            loadOnlineUsers();
        });

    // Connection status
    window.Echo.connector.pusher.connection.bind('connected', () => {
        connectionStatus.innerHTML = `
            <span class="inline-block w-2 h-2 bg-green-500 rounded-full mr-2"></span>
            Ulangan
        `;
    });

    window.Echo.connector.pusher.connection.bind('disconnected', () => {
        connectionStatus.innerHTML = `
            <span class="inline-block w-2 h-2 bg-red-500 rounded-full mr-2"></span>
            Uzilib qoldi
        `;
    });

    window.Echo.connector.pusher.connection.bind('unavailable', () => {
        connectionStatus.innerHTML = `
            <span class="inline-block w-2 h-2 bg-yellow-500 rounded-full animate-pulse mr-2"></span>
            Qayta ulanmoqda...
        `;
    });

    // Heartbeat - har 30 sekundda last_seen yangilanadi
    setInterval(async () => {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            if (!csrfToken) return;

            await fetch('/chat/heartbeat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken.content
                }
            });
        } catch (error) {
            console.error('Heartbeat error:', error);
        }
    }, 30000);

    // Sahifa yopilganda offline qilish
    window.addEventListener('beforeunload', async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) return;

        const formData = new FormData();
        formData.append('_token', csrfToken.content);
        
        navigator.sendBeacon('/chat/offline', formData);
    });

    // Initial load
    loadOnlineUsers();
    scrollToBottom();

    // Refresh online users har 30 sekundda
    setInterval(loadOnlineUsers, 30000);
});