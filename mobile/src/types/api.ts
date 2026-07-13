export interface ApiUser {
  id: number;
  name: string;
  username: string;
  email: string;
}

export interface LoginResponse {
  token: string;
  token_type: 'Bearer';
  user: ApiUser;
}

export interface Author {
  id: number;
  name: string;
  username: string;
}

export interface FeedRanking {
  relationship_depth: number;
  semantic_similarity: number;
  authenticity_score: number;
  freshness_score: number;
  final_score: number;
}

export interface FeedItem {
  id: number;
  author: Author;
  text: string;
  image_url: string | null;
  created_at: string;
  viewer_has_reacted: boolean;
  ranking: FeedRanking;
}

export interface FeedPaginationMeta {
  current_page: number;
  per_page: 20;
  total: number;
  last_page: number;
  has_more: boolean;
}

export interface FeedResponse {
  data: FeedItem[];
  meta: FeedPaginationMeta;
}

export type InterpretedDateFilter = 'today' | 'yesterday' | 'last week' | null;

export interface SearchItem {
  id: number;
  author: Author;
  text: string;
  image_url: string | null;
  created_at: string;
  authenticity_score: number;
  similarity: number;
}

export interface SearchMeta {
  query: string;
  interpreted_date_filter: InterpretedDateFilter;
}

export interface SearchResponse {
  data: SearchItem[];
  meta: SearchMeta;
}

export type InteractionType = 'view' | 'reaction' | 'reply';

export interface InteractionResponse {
  data: {
    id: number;
    post_id: number;
    type: InteractionType;
    created_at: string;
  };
}

export interface ApiErrorResponse {
  message: string;
  errors?: Record<string, string[]>;
}

export type DisplayPost = FeedItem | SearchItem;

export function isFeedItem(post: DisplayPost): post is FeedItem {
  return 'viewer_has_reacted' in post;
}
