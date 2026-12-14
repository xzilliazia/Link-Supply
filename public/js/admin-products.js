import { fetchApiData } from './api.js';

const apiUrlFor = (action) => action.replace('/admin/products', '/api/products');

const showError = (form, error) => {
  let message = form.querySelector('[data-api-error]');

  if (!message) {
    message = document.createElement('p');
    message.dataset.apiError = '';
    message.className = 'mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800';
    message.setAttribute('role', 'alert');
    form.prepend(message);
  }

  message.textContent = error instanceof Error ? error.message : String(error);
};

const productForm = document.getElementById('product-form');

productForm?.addEventListener('submit', async (event) => {
  event.preventDefault();

  const method = productForm.querySelector('[name="_method"]')?.value || 'POST';
  const payload = new FormData(productForm);
  if (method !== 'POST') {
    payload.set('_method', method);
  }

  try {
    const result = await fetchApiData(apiUrlFor(productForm.action), {
      method: 'POST',
      body: payload,
    });

    window.location.assign(`/admin/products/${encodeURIComponent(result.data.id)}`);
  } catch (error) {
    showError(productForm, error);
  }
});

const deleteForm = document.querySelector('form[data-api-delete]');

deleteForm?.addEventListener('submit', async (event) => {
  event.preventDefault();

  try {
    await fetchApiData(apiUrlFor(deleteForm.action), { method: 'DELETE' });
    window.location.assign('/admin/products');
  } catch (error) {
    showError(deleteForm, error);
  }
});
