/**
 * Declarations of the TYPO3 backend modules used here, which the import map resolves at runtime.
 */
declare module '@typo3/core/ajax/ajax-request.js' {
  export default class AjaxRequest {
    constructor(url: string | URL);
    withQueryArguments(data: Record<string, string>): AjaxRequest;
    get(init?: RequestInit): Promise<AjaxResponse>;
    post(data: Record<string, string>, init?: RequestInit): Promise<AjaxResponse>;
  }
  export interface AjaxResponse {
    resolve<T = unknown>(): Promise<T>;
  }
}

declare module '~labels/notifications.messages' {
  const labels: {
    get(key: string, arguments?: Array<string | number> | Record<string, string | number>): string;
  };
  export default labels;
}

interface Window {
  TYPO3: {
    settings: {
      ajaxUrls: Record<string, string>;
    };
  };
}

declare module '@typo3/backend/viewport.js' {
  const Viewport: {
    ContentContainer: {
      setUrl(url: string): void;
    };
  };
  export default Viewport;
}
