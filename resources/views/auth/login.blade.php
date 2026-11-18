<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ClipTop Barbers | Portal Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0b0f17; color: #f3f4f6; }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-center bg-gray-950">
    <div class="w-full min-h-screen flex flex-col md:flex-row">
        <!-- Split Screen Left: Modern Visual Branding -->
        <div class="hidden md:flex md:w-1/2 bg-cover bg-center relative p-12 flex-col justify-between" style="background-image: linear-gradient(to right, rgba(11,15,23,0.85), rgba(11,15,23,0.6)), url('https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&q=80&w=1200');">
            <div>
                <a href="/" class="text-2xl font-bold tracking-wider text-amber-400">CLIPTOP<span class="text-white">BARBERS</span></a>
            </div>
            <div class="space-y-4 max-w-md">
                <blockquote class="text-xl font-medium text-gray-200 leading-relaxed">
                    "Precision cuts, luxury grooming, and effortless studio operations."
                </blockquote>
                <p class="text-sm text-gray-400">&copy; {{ date('Y') }} ClipTop Barbers Suite</p>
            </div>
        </div>

        <!-- Split Screen Right: Form -->
        <div class="w-full md:w-1/2 flex items-center justify-center p-8 bg-slate-900 border-l border-slate-800">
            <div class="w-full max-w-md space-y-8">
                <div class="text-center md:text-left space-y-2">
                    <h2 class="text-3xl font-bold tracking-tight text-white">Staff Login</h2>
                    <p class="text-sm text-gray-400">Sign in to manage bookings and sales</p>
                </div>

                @if(session('error'))
                    <div class="p-4 rounded-lg bg-red-950/50 border border-red-800/50 text-red-300 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="space-y-6">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-gray-300 mb-2">Email Address</label>
                        <input type="email" id="email" name="email" required value="{{ old('email') }}"
                            class="w-full px-4 py-3 rounded-lg bg-slate-800 border border-slate-700 text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all"
                            placeholder="name@cliptopbarbers.com">
                        @error('email') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-gray-300 mb-2">Password</label>
                        <input type="password" id="password" name="password" required
                            class="w-full px-4 py-3 rounded-lg bg-slate-800 border border-slate-700 text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all"
                            placeholder="••••••••">
                        @error('password') <span class="text-xs text-red-400 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center text-gray-400 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded bg-slate-800 border-slate-700 text-amber-500 focus:ring-amber-500">
                            <span class="ml-2">Remember me</span>
                        </label>
                    </div>

                    <button type="submit" 
                        class="w-full py-3.5 px-4 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold tracking-wide transition-all duration-200 transform hover:-translate-y-0.5 shadow-lg shadow-amber-500/20">
                        Sign In
                    </button>
                </form>

                <div class="text-center pt-4">
                    <a href="/" class="text-xs text-gray-500 hover:text-amber-400 transition-colors">&larr; Return to Main Website</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
