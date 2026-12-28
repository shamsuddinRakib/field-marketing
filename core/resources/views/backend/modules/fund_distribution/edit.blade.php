<div class="modal-header py-16 px-24 border-0" data-modal-key="branch-edit">
  <h5 class="modal-title">Assign Fund</h5>
  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body p-24">
  <form id="branchEditForm" action="{{ route('fund-distribution.update', $fundDistribution->id) }}" method="post" data-ajax="true">
    @csrf
    @method('PUT')
    <div class="row">
      <div class="col-md-6 mb-20">
        <label class="form-label text-sm mb-8">Marketing Representative <span class="text-danger">*</span></label>
       <select class="form-control form-control-sm  js-s2-ajax" name="user_id" id="user"
         data-url="{{ route('marketing-representative.marketing-representatives.select2') }}" data-placeholder="Select Marketing Reprenstative">
         <option value="{{$fundDistribution->user_id}}" selected>{{ optional($fundDistribution->user)->name }}</option>

          </select>
        <div class="invalid-feedback d-block user_id-error" style="display:none"></div>
      </div>

      <div class="col-md-6 mb-20">
        <label class="form-label text-sm mb-8">Amount</label>
        <input type="number" name="amount" min="1" value="{{$fundDistribution->amount}}" class="form-control radius-8" placeholder="">
        <div class="invalid-feedback d-block amount-error" style="display:none"></div>
      </div>

      <div class="col-md-6 mb-20">
        <label class="form-label text-sm mb-8">Note</label>
        <input type="text" name="note" value="{{$fundDistribution->note}}" class="form-control radius-8" placeholder="note">
        <div class="invalid-feedback d-block note-error" style="display:none"></div>
      </div>

      @php
        $collectionTypes = \App\Models\backend\FundDistribution::COLLECTION_TYPES;
        $currentCollectionType = $fundDistribution->collection_type ?: '';
      @endphp
      <div class="col-md-6 mb-20">
        <label class="form-label text-sm mb-8">Collection Source Type</label>
        <select name="collection_type" id="fd_edit_collection_type" class="form-select">
          <option value="">Select Source Type (Optional)</option>
          @foreach ($collectionTypes as $key => $label)
            <option value="{{ $key }}" {{ $currentCollectionType === $key ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-6 mb-20" id="fdEditLibraryWrap" style="display: {{ $currentCollectionType === 'library' ? 'block' : 'none' }};">
        <label class="form-label text-sm mb-8">Library <span class="text-danger">*</span></label>
        <select class="form-control form-control-sm js-s2-ajax" name="library_id" id="fd_edit_library_id"
                data-url="{{ route('library.libraries.select2') }}" data-placeholder="Select Library">
          @if ($fundDistribution->library_id && $fundDistribution->library)
            <option value="{{ $fundDistribution->library_id }}" selected>{{ $fundDistribution->library->library_name }}</option>
          @endif
        </select>
        <div class="invalid-feedback d-block library_id-error" style="display:none"></div>
      </div>

      <div class="col-12 mb-20">
        <label class="form-label text-sm mb-8">Source Details / Instruction (Optional)</label>
        <input type="text" name="collection_source" id="fd_edit_collection_source" class="form-control radius-8"
               value="{{ $fundDistribution->collection_source }}"
               placeholder="e.g., Library note / bKash 017XXXXXXXX / Person name">
        <div class="invalid-feedback d-block collection_source-error" style="display:none"></div>
      </div>
    </div>

    <div class="d-flex align-items-center justify-content-center gap-3 mt-16">
      <button type="button" class="btn border border-danger-600 text-danger-600 px-40 py-11 radius-8" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary px-48 py-12 radius-8">Save</button>
    </div>
  </form>
</div>
<script>
  (function () {
    window.S2 && window.S2.auto && window.S2.auto();

    const $type = document.getElementById('fd_edit_collection_type');
    const $libWrap = document.getElementById('fdEditLibraryWrap');
    const $libSelect = document.getElementById('fd_edit_library_id');

    function toggleLibrary() {
      if (!$type || !$libWrap) return;
      const isLibrary = $type.value === 'library';
      $libWrap.style.display = isLibrary ? 'block' : 'none';
      if (!isLibrary && $libSelect) {
        if (window.jQuery && window.jQuery($libSelect).hasClass('select2-hidden-accessible')) {
          window.jQuery($libSelect).val(null).trigger('change');
        } else {
          $libSelect.value = '';
        }
      } else if (isLibrary && window.S2 && window.S2.auto) {
        window.S2.auto();
      }
    }

    if ($type) $type.addEventListener('change', toggleLibrary);
    toggleLibrary();
  })();
</script>