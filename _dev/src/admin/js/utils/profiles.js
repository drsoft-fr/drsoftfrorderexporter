/**
 * Shared profile loader — fetches all export profiles from the AJAX controller.
 *
 * @param {string} ajaxUrl - Admin controller AJAX URL
 * @returns {Promise<Array>}
 */
export async function loadProfiles(ajaxUrl) {
  const params = new URLSearchParams({ ajax: '1', action: 'getProfiles' });
  const response = await fetch(`${ajaxUrl}&${params}`);
  const data = await response.json();
  return data.success ? data.profiles : [];
}
