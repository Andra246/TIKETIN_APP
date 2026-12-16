
import { useCallback, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  Image,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import { useFocusEffect, useRouter } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../constants/api';

// ========================================
// TYPE EVENT
// ========================================

type Event = {
  id: number;
  category_id?: number;
  event_name: string;
  slug: string;
  artist_name: string;
  description?: string;
  poster?: string;
  poster_url?: string;
  event_date: string;
  start_time?: string;
  end_time?: string;
  venue: string;
  address?: string;
  status?: string;
  starting_price?: number | string | null;
};

type EventResponse = {
  status: string;
  message: string;
  data: Event[] | {
    events?: Event[];
  };
};

// ========================================
// COLORS
// ========================================

const COLORS = {
  primary: '#6535D9',
  dark: '#25204B',
  background: '#F8F7FC',
  white: '#FFFFFF',
  text: '#25204B',
  muted: '#888888',
  border: '#EAE7F2',
  red: '#D64545',
};

// ========================================
// FORMAT DATE
// ========================================

const formatDate = (date: string) => {
  if (!date) return '-';

  const parsedDate = new Date(`${date.slice(0, 10)}T00:00:00`);

  if (Number.isNaN(parsedDate.getTime())) {
    return date;
  }

  return parsedDate.toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });
};

// ========================================
// FORMAT TIME
// ========================================

const formatTime = (time?: string) => {
  if (!time) return '';

  return time.slice(0, 5);
};

// ========================================
// FORMAT PRICE
// ========================================

const formatPrice = (price?: number | string | null) => {
  if (price === null || price === undefined || price === '') {
    return 'Harga belum tersedia';
  }

  const amount = Number(price);

  if (Number.isNaN(amount)) {
    return 'Harga belum tersedia';
  }

  return `Rp${amount.toLocaleString('id-ID')}`;
};

// ========================================
// MAIN SCREEN
// ========================================

export default function ExploreScreen() {
  const router = useRouter();

  const [events, setEvents] = useState<Event[]>([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');

  // ========================================
  // FETCH EVENTS
  // ========================================

  const fetchEvents = async () => {
    try {
      setError('');

      const token = await AsyncStorage.getItem('authToken');

      const headers: Record<string, string> = {
        Accept: 'application/json',
      };

      // Token bersifat opsional.
      // Endpoint event dapat diakses tanpa login
      // jika backend memang mengaturnya sebagai publik.

      if (token) {
        headers.Authorization = `Bearer ${token}`;
      }

      const response = await fetch(
        `${API_BASE_URL}/api/v1/events`,
        {
          method: 'GET',
          headers,
        }
      );

      const result: EventResponse = await response.json();

      if (!response.ok || result.status !== 'success') {
        throw new Error(
          result.message || 'Gagal mengambil data event.'
        );
      }

      // Menyesuaikan jika API mengembalikan:
      // data: [...]
      // atau data: { events: [...] }

      let eventData: Event[] = [];

      if (Array.isArray(result.data)) {
        eventData = result.data;
      } else if (
        result.data &&
        Array.isArray(result.data.events)
      ) {
        eventData = result.data.events;
      }

      setEvents(eventData);

    } catch (err) {
      console.error('Fetch Events Error:', err);

      setError(
        err instanceof Error
          ? err.message
          : 'Terjadi kesalahan saat mengambil event.'
      );
    }
  };

  // ========================================
  // LOAD WHEN SCREEN OPENS
  // ========================================

  useFocusEffect(
    useCallback(() => {
      let isActive = true;

      const loadData = async () => {
        setLoading(true);

        await fetchEvents();

        if (!isActive) return;

        setLoading(false);
      };

      loadData();

      return () => {
        isActive = false;
      };
    }, [])
  );

  // ========================================
  // REFRESH
  // ========================================

  const handleRefresh = async () => {
    setRefreshing(true);

    await fetchEvents();

    setRefreshing(false);
  };

  // ========================================
  // SEARCH EVENTS
  // ========================================

  const filteredEvents = events.filter((event) => {
    const keyword = search.toLowerCase().trim();

    if (!keyword) return true;

    return (
      event.event_name?.toLowerCase().includes(keyword) ||
      event.artist_name?.toLowerCase().includes(keyword) ||
      event.venue?.toLowerCase().includes(keyword) ||
      event.address?.toLowerCase().includes(keyword)
    );
  });

  // ========================================
  // EVENT CARD
  // ========================================

  const EventCard = ({ event }: { event: Event }) => {
    const posterUri = event.poster
      ? `${API_BASE_URL}/assets/image/${event.poster}`
      : null;

    return (
      <View style={styles.eventCard}>

        {/* POSTER */}

        {posterUri ? (
          <Image
            source={{ uri: posterUri }}
            style={styles.poster}
            resizeMode="cover"
          />
        ) : (
          <View style={styles.posterPlaceholder}>
            <Text style={styles.posterPlaceholderIcon}>
              🎤
            </Text>

            <Text style={styles.posterPlaceholderText}>
              Poster tidak tersedia
            </Text>
          </View>
        )}

        {/* EVENT INFORMATION */}

        <View style={styles.eventContent}>

          <Text style={styles.artistName}>
            {event.artist_name || 'Artist'}
          </Text>

          <Text style={styles.eventName}>
            {event.event_name}
          </Text>

          {/* DATE */}

          <View style={styles.infoRow}>
            <Text style={styles.infoIcon}>📅</Text>

            <Text style={styles.infoText}>
              {formatDate(event.event_date)}
            </Text>
          </View>

          {/* TIME */}

          {event.start_time && (
            <View style={styles.infoRow}>
              <Text style={styles.infoIcon}>🕒</Text>

              <Text style={styles.infoText}>
                {formatTime(event.start_time)}
                {event.end_time
                  ? ` - ${formatTime(event.end_time)}`
                  : ''}
              </Text>
            </View>
          )}

          {/* VENUE */}

          <View style={styles.infoRow}>
            <Text style={styles.infoIcon}>📍</Text>

            <Text style={styles.infoText} numberOfLines={2}>
              {event.venue || '-'}
            </Text>
          </View>

          {/* PRICE AND BOOKING BUTTON */}

          <View style={styles.priceSection}>
            <View style={styles.priceContainer}>
              <Text style={styles.priceLabel}>
                Mulai dari
              </Text>

              <Text style={styles.priceValue}>
                {formatPrice(event.starting_price)}
              </Text>
            </View>

            <Pressable
              style={styles.bookButton}
              onPress={() =>
                router.push({
                  pathname: '/event-detail',
                  params: {
                    eventId: String(event.id),
                  },
                })
              }
            >
              <Text style={styles.bookButtonText}>
                Book Ticket →
              </Text>
            </Pressable>
          </View>

        </View>
      </View>
    );
  };

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="light" />

      <ScrollView
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={handleRefresh}
            colors={[COLORS.primary]}
          />
        }
        contentContainerStyle={styles.scrollContent}
      >

        {/* HEADER */}

        <View style={styles.header}>
          <Pressable
            style={styles.backButton}
            onPress={() => router.back()}
          >
            <Text style={styles.backIcon}>‹</Text>
          </Pressable>

          <View style={styles.headerInfo}>
            <Text style={styles.logo}>
              TicketIn.
            </Text>

            <Text style={styles.headerSubtitle}>
              Discover Your Favorite Concerts
            </Text>
          </View>

          <Text style={styles.headerIcon}>🎤</Text>
        </View>

        {/* TITLE */}

        <View style={styles.titleSection}>
          <Text style={styles.pageTitle}>
            Explore Events
          </Text>

          <Text style={styles.pageDescription}>
            Temukan konser favoritmu dan pilih event
            yang ingin kamu kunjungi.
          </Text>
        </View>

        {/* SEARCH */}

        <View style={styles.searchContainer}>
          <Text style={styles.searchIcon}>⌕</Text>

          <TextInput
            style={styles.searchInput}
            placeholder="Cari event, artis, atau venue..."
            placeholderTextColor="#999999"
            value={search}
            onChangeText={setSearch}
            autoCapitalize="none"
          />

          {search.length > 0 && (
            <Pressable onPress={() => setSearch('')}>
              <Text style={styles.clearSearch}>✕</Text>
            </Pressable>
          )}
        </View>

        {/* EVENT COUNT */}

        {!loading && error === '' && (
          <View style={styles.countContainer}>
            <Text style={styles.countTitle}>
              {search
                ? 'Hasil Pencarian'
                : 'All Events'}
            </Text>

            <Text style={styles.countText}>
              {filteredEvents.length} Event
            </Text>
          </View>
        )}

        {/* LOADING */}

        {loading && (
          <View style={styles.centerContainer}>
            <ActivityIndicator
              size="large"
              color={COLORS.primary}
            />

            <Text style={styles.loadingText}>
              Memuat daftar event...
            </Text>
          </View>
        )}

        {/* ERROR */}

        {!loading && error !== '' && (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyIcon}>⚠️</Text>

            <Text style={styles.emptyTitle}>
              Gagal Memuat Event
            </Text>

            <Text style={styles.emptyDescription}>
              {error}
            </Text>

            <Pressable
              style={styles.retryButton}
              onPress={handleRefresh}
            >
              <Text style={styles.retryText}>
                Coba Lagi
              </Text>
            </Pressable>
          </View>
        )}

        {/* EVENT LIST */}

        {!loading &&
          error === '' &&
          filteredEvents.length > 0 && (
            <View style={styles.eventSection}>
              {filteredEvents.map((event) => (
                <EventCard
                  key={event.id}
                  event={event}
                />
              ))}
            </View>
          )}

        {/* EMPTY SEARCH */}

        {!loading &&
          error === '' &&
          filteredEvents.length === 0 && (
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyIcon}>🎫</Text>

              <Text style={styles.emptyTitle}>
                Event Tidak Ditemukan
              </Text>

              <Text style={styles.emptyDescription}>
                {search
                  ? 'Tidak ada event yang sesuai dengan pencarianmu.'
                  : 'Saat ini belum ada event yang tersedia.'}
              </Text>

              {search.length > 0 && (
                <Pressable
                  style={styles.retryButton}
                  onPress={() => setSearch('')}
                >
                  <Text style={styles.retryText}>
                    Hapus Pencarian
                  </Text>
                </Pressable>
              )}
            </View>
          )}

        {/* FOOTER */}

        <View style={styles.footer}>
          <Text style={styles.footerLogo}>
            TicketIn.
          </Text>

          <Text style={styles.footerText}>
            Your concert journey starts here.
          </Text>

          <Text style={styles.copyright}>
            © 2026 TicketIn. All Rights Reserved.
          </Text>
        </View>

      </ScrollView>
    </SafeAreaView>
  );
}

// ========================================
// STYLES
// ========================================

const styles = StyleSheet.create({

  safeArea: {
    flex: 1,
    backgroundColor: COLORS.background,
  },

  scrollContent: {
    paddingBottom: 20,
  },

  // HEADER

  header: {
    backgroundColor: COLORS.dark,
    minHeight: 85,
    paddingHorizontal: 20,
    paddingVertical: 15,
    flexDirection: 'row',
    alignItems: 'center',
  },

  backButton: {
    width: 35,
    height: 40,
    justifyContent: 'center',
  },

  backIcon: {
    color: '#FFFFFF',
    fontSize: 35,
  },

  headerInfo: {
    flex: 1,
    marginLeft: 10,
  },

  logo: {
    color: '#FFFFFF',
    fontSize: 25,
    fontWeight: 'bold',
  },

  headerSubtitle: {
    color: '#D0CBE0',
    fontSize: 10,
    marginTop: 3,
  },

  headerIcon: {
    fontSize: 25,
  },

  // TITLE

  titleSection: {
    paddingHorizontal: 22,
    paddingTop: 28,
    paddingBottom: 18,
  },

  pageTitle: {
    fontSize: 25,
    fontWeight: 'bold',
    color: COLORS.text,
  },

  pageDescription: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 21,
    marginTop: 8,
  },

  // SEARCH

  searchContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.white,
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 12,
    marginHorizontal: 20,
    paddingHorizontal: 14,
    height: 48,
  },

  searchIcon: {
    fontSize: 23,
    color: COLORS.muted,
    marginRight: 10,
  },

  searchInput: {
    flex: 1,
    color: COLORS.text,
    fontSize: 12,
    paddingVertical: 8,
  },

  clearSearch: {
    color: COLORS.muted,
    fontSize: 16,
    padding: 5,
  },

  // EVENT COUNT

  countContainer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginHorizontal: 20,
    marginTop: 25,
    marginBottom: 15,
  },

  countTitle: {
    color: COLORS.text,
    fontSize: 17,
    fontWeight: 'bold',
  },

  countText: {
    color: COLORS.muted,
    fontSize: 12,
  },

  // EVENT LIST

  eventSection: {
    paddingHorizontal: 20,
  },

  eventCard: {
    backgroundColor: COLORS.white,
    borderRadius: 15,
    marginBottom: 20,
    overflow: 'hidden',
    elevation: 2,
    shadowColor: '#000000',
    shadowOpacity: 0.06,
    shadowRadius: 5,
  },

  poster: {
    width: '100%',
    height: 190,
    backgroundColor: '#EEEEEE',
  },

  posterPlaceholder: {
    width: '100%',
    height: 190,
    backgroundColor: '#EAE5F8',
    justifyContent: 'center',
    alignItems: 'center',
  },

  posterPlaceholderIcon: {
    fontSize: 45,
  },

  posterPlaceholderText: {
    color: COLORS.muted,
    fontSize: 12,
    marginTop: 8,
  },

  eventContent: {
    padding: 17,
  },

  artistName: {
    color: COLORS.primary,
    fontSize: 11,
    fontWeight: 'bold',
    marginBottom: 5,
  },

  eventName: {
    color: COLORS.text,
    fontSize: 18,
    fontWeight: 'bold',
    marginBottom: 15,
  },

  infoRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    marginBottom: 10,
  },

  infoIcon: {
    fontSize: 13,
    width: 25,
  },

  infoText: {
    flex: 1,
    color: COLORS.muted,
    fontSize: 12,
    lineHeight: 19,
  },

  // PRICE AND BOOKING BUTTON

  priceSection: {
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
    marginTop: 7,
    paddingTop: 14,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 10,
  },

  priceContainer: {
    flex: 1,
  },

  bookButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 15,
    paddingVertical: 12,
    borderRadius: 9,
  },

  bookButtonText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: 'bold',
  },

  priceLabel: {
    color: COLORS.muted,
    fontSize: 10,
  },

  priceValue: {
    color: COLORS.primary,
    fontSize: 17,
    fontWeight: 'bold',
    marginTop: 4,
  },

  // LOADING

  centerContainer: {
    padding: 50,
    alignItems: 'center',
  },

  loadingText: {
    color: COLORS.muted,
    fontSize: 13,
    marginTop: 12,
  },

  // EMPTY STATE

  emptyContainer: {
    backgroundColor: COLORS.white,
    borderRadius: 14,
    padding: 28,
    alignItems: 'center',
    marginHorizontal: 20,
    marginTop: 20,
  },

  emptyIcon: {
    fontSize: 42,
    marginBottom: 13,
  },

  emptyTitle: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
    textAlign: 'center',
  },

  emptyDescription: {
    color: COLORS.muted,
    fontSize: 12,
    lineHeight: 20,
    textAlign: 'center',
    marginTop: 9,
  },

  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingVertical: 11,
    borderRadius: 8,
    marginTop: 17,
  },

  retryText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
    fontSize: 12,
  },

  // FOOTER

  footer: {
    backgroundColor: COLORS.dark,
    paddingHorizontal: 25,
    paddingVertical: 30,
    alignItems: 'center',
    marginTop: 30,
  },

  footerLogo: {
    color: '#A98AFF',
    fontSize: 26,
    fontWeight: 'bold',
  },

  footerText: {
    color: '#D0CBE0',
    fontSize: 12,
    textAlign: 'center',
    marginTop: 10,
  },

  copyright: {
    color: '#BBB5D0',
    fontSize: 10,
    marginTop: 22,
  },

});
