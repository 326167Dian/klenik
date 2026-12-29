{{-- Ruang video satu tahap. Butuh: $halaman, $tahap, $video (keyBy tahap), $bolehIsiVideo. --}}
@php($v = $video->get($tahap))
<div class="vid">
@if ($v)
<div class="vid-frame"><iframe src="{{ $v->embed_url }}" title="Video tutorial: {{ \App\Models\TutorialVideo::HALAMAN[$halaman]['tahap'][$tahap] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div>
<p class="vid-link"><a href="https://www.youtube.com/watch?v={{ $v->youtube_id }}" target="_blank" rel="noopener">Buka di YouTube</a>
@if ($bolehIsiVideo) · <a href="{{ route('inventory.tutorial.video.index') }}#video-{{ $halaman }}-{{ $tahap }}">Ganti link video</a>@endif</p>
@else
<div class="vid-empty"><span>Video tutorial belum tersedia.</span>
@if ($bolehIsiVideo)<a href="{{ route('inventory.tutorial.video.index') }}#video-{{ $halaman }}-{{ $tahap }}">Isi link video</a>@endif</div>
@endif
</div>
