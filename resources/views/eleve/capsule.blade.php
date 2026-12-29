@php $scenes = config("capsules.$module"); @endphp
@if (file_exists(public_path("videos/$module.mp4")))
    <video class="capsule" controls preload="metadata" src="{{ asset("videos/$module.mp4") }}"></video>
@elseif ($scenes)
    <figure class="capsule" data-capsule='@json($scenes)'>
        <div class="ecran"><p class="scene">{!! str_replace(['[', ']'], ['<mark>', '</mark>'], e($scenes[0][0])) !!}</p></div>
        <figcaption class="sous-titre">{{ $scenes[0][1] }}</figcaption>
        <progress max="{{ count($scenes) }}" value="0">Avancement de la capsule</progress>
        <button type="button" class="bouton discret lire">▶ Regarder la capsule</button>
    </figure>
@endif
