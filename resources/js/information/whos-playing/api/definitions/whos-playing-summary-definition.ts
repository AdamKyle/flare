import WhosPlayingCountsDefinition from './whos-playing-counts-definition';

export default interface WhosPlayingSummaryDefinition {
  online_now: number;
  signup_summary: WhosPlayingCountsDefinition;
  login_summary: WhosPlayingCountsDefinition;
}
