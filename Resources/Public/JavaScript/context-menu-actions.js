/*
 * "Clear cache for this page and its subpages" in the context menu of pages
 */
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';

class FlushTreeCacheActions {
  static async flushTreeCache(table, uid, dataset) {
    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.w3c_treecacheflush_flush).post({ id: uid });
      const result = await response.resolve();
      if (result?.success === true) {
        Notification.success(result.title, result.message);
      } else {
        // An unexpected answer has no message, e.g. after the session has expired
        Notification.error(result?.title ?? dataset.errorTitle, result?.message ?? dataset.errorMessage);
      }
    } catch {
      Notification.error(dataset.errorTitle, dataset.errorMessage);
    }
  }
}

export default FlushTreeCacheActions;
