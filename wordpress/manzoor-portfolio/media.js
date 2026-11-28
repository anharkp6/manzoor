document.querySelectorAll('.manzoor-media').forEach((field) => {
  const input = field.querySelector('input');
  const images = field.querySelector('.manzoor-images');
  const multiple = field.dataset.multiple === '1';
  const picker = wp.media({ title: multiple ? 'Select gallery images' : 'Select an image',
    button: { text: 'Use selected artwork' }, library: { type: 'image' }, multiple });

  field.querySelector('.manzoor-pick').addEventListener('click', () => picker.open());
  field.querySelector('.manzoor-clear').addEventListener('click', () => {
    input.value = '';
    images.replaceChildren();
  });
  picker.on('open', () => {
    const selection = picker.state().get('selection');
    selection.reset(input.value.split(',').filter(Boolean).map((id) => wp.media.attachment(Number(id))));
  });
  picker.on('select', () => {
    const selected = picker.state().get('selection').toJSON();
    input.value = selected.map((image) => image.id).join(',');
    images.replaceChildren(...selected.map((image) => {
      const preview = new Image(72, 72);
      preview.src = image.sizes?.thumbnail?.url || image.url;
      preview.alt = image.alt || '';
      preview.style.objectFit = 'cover';
      return preview;
    }));
  });
});
