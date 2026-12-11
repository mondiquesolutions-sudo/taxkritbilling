@php
    $isDemo = (auth()->check() && in_array(auth()->user()->email, ['demo@taxkritbilling.com', 'demo.ca@taxkritbilling.com'])) || session('is_demo_session');
    $status = \App\Services\DemoDataResetService::getResetStatus();
@endphp

@if($isDemo)
<div id="demo-floating-banner" class="bg-gradient-to-r from-amber-600 via-orange-600 to-amber-700 text-white px-4 py-1.5 text-xs font-semibold shadow-md flex flex-wrap items-center justify-between sticky top-0 z-50 border-b border-amber-500/40">
    <div class="flex items-center space-x-2 my-0.5">
        <span class="inline-block w-2 h-2 rounded-full bg-yellow-300 animate-ping"></span>
        <span class="font-bold tracking-wide">LIVE DEMO MODE:</span>
        <span class="hidden sm:inline text-amber-100">All test data automatically resets back to pristine original state every 30 minutes.</span>
    </div>

    <div class="flex items-center space-x-3 my-0.5">
        <div class="flex items-center space-x-1.5 bg-black/30 px-2.5 py-0.5 rounded-lg border border-black/20 font-mono text-[11px]">
            <i class="fa-solid fa-clock-rotate-left text-amber-300"></i>
            <span>Resets in:</span>
            <span id="demo-banner-timer" class="font-bold text-yellow-300">--:--</span>
        </div>

        <form action="{{ route('demo.reset') }}" method="POST" class="inline m-0">
            @csrf
            <button type="submit" class="bg-white hover:bg-amber-50 text-orange-800 px-2.5 py-0.5 rounded-md font-bold text-[11px] shadow transition flex items-center space-x-1">
                <i class="fa-solid fa-rotate text-[10px]"></i>
                <span>Reset Now</span>
            </button>
        </form>

        <a href="{{ route('demo.index') }}" class="text-amber-200 hover:text-white underline text-[11px] ml-1">
            Exit Demo
        </a>
    </div>
</div>

<script>
(function() {
    let demoSec = {{ $status['remaining_seconds'] ?? 1800 }};
    const timerElem = document.getElementById('demo-banner-timer');

    function updateBannerClock() {
        if (!timerElem) return;
        if (demoSec <= 0) {
            timerElem.innerText = "00:00";
            setTimeout(() => { window.location.reload(); }, 2000);
            return;
        }

        const m = Math.floor(demoSec / 60);
        const s = demoSec % 60;
        timerElem.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
        demoSec--;
    }

    updateBannerClock();
    setInterval(updateBannerClock, 1000);
})();
</script>
@endif
