<dialog id="reference-{{ $reviewKey }}" class="dance-reference" aria-labelledby="reference-title-{{ $reviewKey }}">
  <header>
    <div><small>{{ $a['application_code'] }} · Practice only</small><h3 id="reference-title-{{ $reviewKey }}">Compare dance ratings</h3></div>
    <button type="button" data-reference-close>Close</button>
  </header>
  <p>Watch the full clip before opening the AI review. Enter your own scores out of 20. For an independent check, use each clip once and choose a reviewer who has not seen its AI scores.</p>
  <video controls playsinline preload="none" aria-label="Dance performance" src="{{ route($auditionDocumentRoute, ['documentId' => $referenceVideo['document_id']]) }}"></video>
  <form method="dialog" autocomplete="off">
    <table>
      <thead><tr><th scope="col">Criterion</th><th scope="col">Yours</th><th scope="col">AI</th><th scope="col">Gap</th></tr></thead>
      <tbody>
        @foreach (\App\Services\AuditionIntelligenceService::performanceRubric(false) as $key => $label)
          <tr data-reference-row data-points="{{ $suggestions[$key] }}">
            <th scope="row">{{ $label }}</th>
            <td><input type="number" aria-label="{{ $label }} out of 20" min="0" max="20" step="0.01" required></td>
            <td data-model>—</td><td data-gap>—</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <p role="status" data-reference-result>Scores stay in this window. Closing clears them. Official evaluations stay unchanged.</p>
    <button type="submit" class="ar-btn">Reveal comparison</button>
  </form>
</dialog>
