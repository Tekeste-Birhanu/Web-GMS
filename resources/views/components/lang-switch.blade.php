<div class="lang-switch mr-4 sm:mr-6" role="group" aria-label="{{ __('Language') }}">
    <form method="POST" action="{{ route('locale.switch') }}" class="inline">
        @csrf
        <input type="hidden" name="locale" value="en">
        <button type="submit" class="lang-btn {{ app()->getLocale() === 'en' ? 'is-active' : '' }}">EN</button>
    </form>

    <form method="POST" action="{{ route('locale.switch') }}" class="inline">
        @csrf
        <input type="hidden" name="locale" value="am">
        <button type="submit" class="lang-btn {{ app()->getLocale() === 'am' ? 'is-active' : '' }}">አማ</button>
    </form>
</div>
