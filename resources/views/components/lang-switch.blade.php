<div class="lang-switch inline-flex items-center">
    @php $isEnglish = app()->getLocale() === 'en'; @endphp

    <div class="relative inline-flex h-7 w-20 items-center rounded-full border border-green-200 bg-white p-0.5">

        <!-- Sliding background -->
        <span class="absolute top-0.5 left-0.5 h-6 w-[calc(50%-0.125rem)] rounded-full bg-green-600 transform transition duration-200 ease-out {{ $isEnglish ? 'translate-x-0' : 'translate-x-full' }}"></span>

        <!-- English -->
        <form method="POST" action="{{ route('locale.switch') }}" class="relative z-10 w-1/2">
            @csrf
            <input type="hidden" name="locale" value="en">
            <button type="submit"
                class="w-full h-6 flex items-center justify-center rounded-full text-[10px] font-semibold transition
                {{ $isEnglish ? 'text-white' : 'text-green-700 hover:text-green-800' }}">
                EN
            </button>
        </form>

        <!-- Amharic -->
        <form method="POST" action="{{ route('locale.switch') }}" class="relative z-10 w-1/2">
            @csrf
            <input type="hidden" name="locale" value="am">
            <button type="submit"
                class="w-full h-6 flex items-center justify-center rounded-full text-[10px] font-semibold transition
                {{ !$isEnglish ? 'text-white' : 'text-green-700 hover:text-green-800' }}">
                አማ
            </button>
        </form>

    </div>
</div>