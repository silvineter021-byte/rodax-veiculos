const searchForm = document.querySelector('#vehicle-search');
if (searchForm) {
  const typeSelect=searchForm.querySelector('[name="category"]');searchForm.querySelector('.search-fields').prepend(typeSelect.closest('label'));
  typeSelect.addEventListener('change',()=>{searchForm.querySelector('[name="fipe_code"]')?.remove();searchForm.querySelectorAll('[name="body_type"],[name="traction_axles"]').forEach(x=>{if(x.type==='radio')x.checked=x.value==='';else x.value=''});searchForm.querySelectorAll('[name="equipment[]"]').forEach(x=>x.checked=false)});
  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  searchForm.querySelector('[data-equipment-search]').addEventListener('input', event => {
    const query = normalize(event.target.value.trim());
    let visible = 0;
    searchForm.querySelectorAll('[data-equipment-group]').forEach(group => {
      let matches = 0;
      group.querySelectorAll('[data-equipment-label]').forEach(label => {
        label.hidden = !normalize(label.dataset.equipmentLabel).includes(query);
        if (!label.hidden) matches++;
      });
      group.hidden = matches === 0;
      if (query && matches) group.open = true;
      visible += matches;
    });
    searchForm.querySelector('[data-equipment-empty]').hidden = visible > 0;
  });
  searchForm.querySelectorAll('input[type=checkbox], select').forEach(control => {
    control.addEventListener('change', () => searchForm.requestSubmit());
  });
}
