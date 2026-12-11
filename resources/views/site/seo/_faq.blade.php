<h2>Questions people ask</h2>
@foreach($faqs as [$q, $a])
    <details>
        <summary>{{ $q }}</summary>
        <p>{{ $a }}</p>
    </details>
@endforeach
