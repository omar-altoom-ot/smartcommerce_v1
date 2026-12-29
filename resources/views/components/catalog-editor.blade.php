<div id="catalog-editor" translate="no" data-type="{{ $type }}" data-rows="{{ json_encode($entity?->translations->keyBy('locale') ?? []) }}"></div>
