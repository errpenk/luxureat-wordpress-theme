(() => {
  const editor = document.querySelector('#luxureat-product-editor, #luxureat-recipe-editor, #luxureat-event-editor, #luxureat-story-editor, #luxureat-page-background-editor, #luxureat-collection-film-editor');
  if (!editor || !window.wp?.media) return;
  const reindex = group => {
    group.querySelectorAll('[data-product-rows] > [data-product-row]').forEach((row, index) => {
      row.querySelectorAll('[data-product-field]').forEach(input => {
        input.name = `${editor.dataset.editorPrefix || "luxureat_product"}[${group.dataset.productGroup}][${index}][${input.dataset.productField}]`;
      });
    });
  };
  editor.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const row = button.closest('[data-product-row]');
    const group = button.closest('[data-product-group]');
    if (button.hasAttribute('data-product-add')) {
      group.querySelector('[data-product-rows]').append(group.querySelector('template').content.cloneNode(true));
      reindex(group);
    } else if (button.hasAttribute('data-product-remove') && group) {
      row.remove(); reindex(group);
    } else if (button.dataset.productMove && group) {
      if (button.dataset.productMove === 'up' && row.previousElementSibling) row.previousElementSibling.before(row);
      if (button.dataset.productMove === 'down' && row.nextElementSibling) row.nextElementSibling.after(row);
      reindex(group);
    } else if (button.hasAttribute('data-product-media-clear')) {
      button.parentElement.querySelector('[data-product-field]').value = '';
      button.parentElement.querySelector('[data-product-media-label]').textContent = '尚未选择';
    } else if (button.dataset.productMedia) {
      const field = button.dataset.productMedia;
      const input = row.querySelector(`[data-product-field="${field}"]`);
      const type = field !== 'src' ? 'image' : row.dataset.mediaType || (!group ? 'application/pdf' : /^(videoUrls|showcaseVideoUrls)$/.test(group.dataset.productGroup) ? 'video' : row.querySelector('[data-product-field="type"]')?.value || 'image');
      const frame = wp.media({title: '选择这一处使用的媒体', button: {text: '使用所选媒体'}, library: {type}, multiple: false});
      frame.on('open', () => { if (input.value) frame.state().get('selection').add(wp.media.attachment(Number(input.value))); });
      frame.on('select', () => {
        const selected = frame.state().get('selection').first().toJSON();
        input.value = selected.id;
        const follow = row.closest('[data-event-media-role]')?.querySelector('[data-follow-featured]');
        if (follow && field === 'src') follow.checked = false;
        button.parentElement.querySelector('[data-product-media-label]').textContent = `${selected.title || selected.filename} (#${selected.id})`;
      });
      frame.open();
    }
  });
})();
