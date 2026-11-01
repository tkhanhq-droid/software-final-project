@if($paginator->hasPages())
    <nav class="pagination" aria-label="Phân trang">
        <span>Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} · {{ $paginator->total() }} kết quả</span>
        <div class="actions">
            @if($paginator->previousPageUrl()) <a class="button secondary" href="{{ $paginator->previousPageUrl() }}">Trang trước</a> @endif
            @if($paginator->nextPageUrl()) <a class="button secondary" href="{{ $paginator->nextPageUrl() }}">Trang sau</a> @endif
        </div>
    </nav>
@endif
