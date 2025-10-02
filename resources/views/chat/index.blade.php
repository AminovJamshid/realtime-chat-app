<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Real-time Chat 💬') }}
            </h2>
            <p class="text-sm text-gray-600" id="connection-status">
                <span class="inline-block w-2 h-2 bg-yellow-500 rounded-full animate-pulse mr-2"></span>
                Ulanmoqda...
            </p>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <input type="hidden" id="current-user-id" value="{{ auth()->id() }}">
            
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <!-- Sidebar: Online Users -->
                <div class="lg:col-span-1">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-4 flex items-center">
                            👥 Online
                            <span id="online-count" class="ml-2 bg-green-500 text-white text-sm px-2 py-1 rounded-full">0</span>
                        </h2>
                        <div id="online-users" class="space-y-2">
                            <!-- Online users will be inserted here -->
                        </div>
                    </div>

                    <!-- User Info -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 mt-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">👤 Sizning ma'lumotlaringiz</h3>
                        <div class="space-y-2 text-sm">
                            <p><strong>Ism:</strong> {{ auth()->user()->name }}</p>
                            <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
                            <p><strong>Status:</strong> <span class="text-green-600 font-semibold">Online</span></p>
                        </div>
                    </div>
                </div>

                <!-- Main Chat Area -->
                <div class="lg:col-span-3">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg flex flex-col" style="height: 600px;">
                        <!-- Messages Container -->
                        <div id="messages" class="flex-1 overflow-y-auto p-6 space-y-4">
                            @foreach($messages as $msg)
                                <div class="flex {{ $msg->user_id == auth()->id() ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-xs lg:max-w-md">
                                        <div class="text-sm text-gray-600 mb-1 {{ $msg->user_id == auth()->id() ? 'text-right' : 'text-left' }}">
                                            {{ $msg->user->name }} • {{ $msg->time_ago }}
                                        </div>
                                        <div class="px-4 py-2 rounded-lg {{ $msg->user_id == auth()->id() ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800' }}">
                                            {{ $msg->message }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Input Form -->
                        <div class="border-t p-4 bg-gray-50">
                            <form id="message-form" class="flex gap-2">
                                @csrf
                                <input 
                                    type="text" 
                                    id="message-input" 
                                    placeholder="Xabar yozing..." 
                                    class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    required
                                    maxlength="1000"
                                >
                                <button 
                                    type="submit" 
                                    class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg transition font-semibold"
                                >
                                    Yuborish 📤
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @vite(['resources/js/chat.js'])
</x-app-layout>