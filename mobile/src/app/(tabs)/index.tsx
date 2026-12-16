
import { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { LinearGradient } from 'expo-linear-gradient';
import { StatusBar } from 'expo-status-bar';
import { useFocusEffect, useRouter } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../../constants/api';
// ==========================================
// API CONFIGURATION
// ==========================================

type Event = {
  id: string;
  category_id: string;
  event_name: string;
  slug: string;
  artist_name: string;
  description: string;
  poster: string;
  event_date: string;
  start_time: string;
  end_time: string;
  venue: string;
  address: string;
  status: string;
  category_name: string;
  starting_price: string | null;
  poster_url: string | null;
};

type EventResponse = {
  status: string;
  message: string;
  data: Event[];
};

type User = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  role_id: number;
};

// ==========================================
// COLORS
// ==========================================

const COLORS = {
  primary: '#6535D9',
  primaryDark: '#4D27B5',
  blue: '#252B91',
  purple: '#5535C8',
  violet: '#963EE8',
  yellow: '#FFE45C',
  text: '#263238',
  muted: '#777777',
  background: '#FFFFFF',
  section: '#F8F7FC',
  footer: '#25204B',
};

// ==========================================
// CATEGORIES
// ==========================================

const categories = [
  { icon: '🎵', name: 'Music' },
  { icon: '🎤', name: 'Concert' },
  { icon: '🎉', name: 'Festival' },
  { icon: '⚽', name: 'Sports' },
  { icon: '🎭', name: 'Arts' },
];

// ==========================================
// HELPER FUNCTIONS
// ==========================================

const formatDate = (date: string) => {
  return new Date(`${date}T00:00:00`).toLocaleDateString(
    'id-ID',
    {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }
  );
};

const formatPrice = (price: string | null) => {
  if (!price) {
    return 'Belum tersedia';
  }

  return `Rp ${Number(price).toLocaleString('id-ID')}`;
};

// ==========================================
// HOME SCREEN
// ==========================================

export default function HomeScreen() {
  const router = useRouter();

  const [search, setSearch] = useState('');
  const [user, setUser] = useState<User | null>(null);
  const [loggingOut, setLoggingOut] = useState(false);

  // ========================================
  // CHECK LOGIN STATUS
  // ========================================

  useFocusEffect(
    useCallback(() => {
      let isActive = true;

      const checkLogin = async () => {
        try {
          const userData = await AsyncStorage.getItem('userData');

          if (!isActive) return;

          if (userData) {
            setUser(JSON.parse(userData) as User);
          } else {
            setUser(null);
          }
        } catch (err) {
          console.error('Check Login Error:', err);
          if (isActive) setUser(null);
        }
      };

      checkLogin();

      return () => {
        isActive = false;
      };
    }, [])
  );

  // ========================================
  // LOGOUT
  // ========================================

  const handleLogout = () => {
    Alert.alert(
      'Logout',
      'Apakah kamu yakin ingin keluar dari akun?',
      [
        {
          text: 'Batal',
          style: 'cancel',
        },
        {
          text: 'Logout',
          style: 'destructive',
          onPress: async () => {
            if (loggingOut) return;

            setLoggingOut(true);

            try {
              const token = await AsyncStorage.getItem('authToken');

              // Hapus sesi lokal terlebih dahulu.
              await AsyncStorage.multiRemove([
                'authToken',
                'userData',
              ]);

              // Perbarui tampilan Landing Page.
              setUser(null);
              setLoggingOut(false);

              // Kirim logout ke backend tanpa menunggu respons.
              if (token) {
                fetch(`${API_BASE_URL}/api/v1/auth/logout`, {
                  method: 'POST',
                  headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/json',
                  },
                }).catch((err) => {
                  console.log('Server Logout Error:', err);
                });
              }
            } catch (err) {
              console.error('Logout Error:', err);

              setLoggingOut(false);

              Alert.alert(
                'Logout Gagal',
                'Terjadi kesalahan saat menghapus sesi akun.'
              );
            }
          },
        },
      ]
    );
  };

  // ========================================
  // API STATES
  // ========================================

  const [events, setEvents] = useState<Event[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  // ========================================
  // FETCH EVENTS FROM API
  // ========================================

  const fetchEvents = async () => {
    try {
      setLoading(true);
      setError('');

      const response = await fetch(
        `${API_BASE_URL}/api/v1/events`
      );

      if (!response.ok) {
        throw new Error(`HTTP Error: ${response.status}`);
      }

      const result: EventResponse = await response.json();

      if (result.status === 'success') {
        setEvents(result.data);
      } else {
        throw new Error(result.message);
      }
    } catch (err) {
      console.error('Fetch Events Error:', err);

      setError(
        'Tidak dapat mengambil data event. Periksa koneksi internet dan server TicketIn.'
      );
    } finally {
      setLoading(false);
    }
  };

  // Fetch data ketika Home dibuka
  useEffect(() => {
    fetchEvents();
  }, []);

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="dark" />

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {/* NAVBAR */}

        <View style={styles.navbar}>
          <Text style={styles.logo}>TicketIn.</Text>

          <View style={styles.navActions}>
            {user ? (
              <>
                <Text
                  style={styles.userGreeting}
                  numberOfLines={1}
                >
                  Hi, {user.name}
                </Text>

                <Pressable
                  onPress={handleLogout}
                  disabled={loggingOut}
                  style={[
                    styles.registerButton,
                    loggingOut && styles.disabledButton,
                  ]}
                >
                  <Text style={styles.registerText}>
                    {loggingOut ? 'Logging out...' : 'Logout'}
                  </Text>
                </Pressable>
              </>
            ) : (
              <>
                <Pressable
                  onPress={() => router.push('/auth/login')}
                  style={styles.loginButton}
                >
                  <Text style={styles.loginText}>Login</Text>
                </Pressable>

                <Pressable
                  onPress={() => router.push('/auth/register')}
                  style={styles.registerButton}
                >
                  <Text style={styles.registerText}>Register</Text>
                </Pressable>
              </>
            )}
          </View>
        </View>

        {/* HERO SECTION */}

        <LinearGradient
          colors={[
            COLORS.blue,
            COLORS.purple,
            COLORS.violet,
          ]}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={styles.hero}
        >
          <View style={styles.heroContent}>
            <Text style={styles.heroTag}>
              ✨ YOUR EVENT, YOUR EXPERIENCE
            </Text>

            <Text style={styles.heroTitle}>
              Discover Events.{'\n'}
              <Text style={styles.heroHighlight}>
                Get Your Tickets.
              </Text>
            </Text>

            <Text style={styles.heroDescription}>
              Temukan berbagai konser musik, festival, dan event
              menarik lainnya. Jelajahi acara favoritmu dan pesan
              tiket dengan mudah melalui TicketIn.
            </Text>

            <View style={styles.heroButtons}>
              <Pressable
                style={styles.primaryButton}
                onPress={() => router.push('/explore')}
              >
                <Text style={styles.primaryButtonText}>
                  🎟 Explore Events
                </Text>
              </Pressable>

              <Pressable
                style={styles.secondaryButton}
                onPress={() =>
                  Alert.alert(
                    'About TicketIn',
                    'TicketIn merupakan platform pemesanan tiket acara.'
                  )
                }
              >
                <Text style={styles.secondaryButtonText}>
                  Learn More
                </Text>
              </Pressable>
            </View>

            {/* HERO STATS */}

            <View style={styles.heroStats}>
              <View style={styles.statItem}>
                <Text style={styles.statNumber}>100+</Text>
                <Text style={styles.statLabel}>Events</Text>
              </View>

              <View style={styles.statItem}>
                <Text style={styles.statNumber}>50+</Text>
                <Text style={styles.statLabel}>Artists</Text>
              </View>

              <View style={styles.statItem}>
                <Text style={styles.statNumber}>Easy</Text>
                <Text style={styles.statLabel}>Booking</Text>
              </View>
            </View>
          </View>

          {/* HERO IMAGE */}

          <View style={styles.heroVisual}>
            <View style={styles.heroImageContainer}>
              <Image
                source={require('../../../assets/images/konser.jpg')}
                style={styles.heroImage}
                resizeMode="cover"
              />
            </View>

            <View style={styles.floatingCardTop}>
              <Text style={styles.floatingText}>
                🎵 Live Music Experience
              </Text>
            </View>

            <View style={styles.floatingCardBottom}>
              <Text style={styles.floatingText}>
                🎟 Your Ticket, Your Experience!
              </Text>
            </View>
          </View>
        </LinearGradient>

        {/* SEARCH EVENT */}

        <View style={styles.searchSection}>
          <View style={styles.searchBox}>
            <Text style={styles.searchIcon}>🔍</Text>

            <TextInput
              value={search}
              onChangeText={setSearch}
              placeholder="Cari konser, artis, atau event favoritmu..."
              placeholderTextColor="#888888"
              style={styles.searchInput}
              returnKeyType="search"
              onSubmitEditing={() => router.push('/explore')}
            />

            <Pressable
              style={styles.searchButton}
              onPress={() => router.push('/explore')}
            >
              <Text style={styles.searchButtonText}>Search</Text>
            </Pressable>
          </View>
        </View>

        {/* EVENT CATEGORIES */}

        <View style={styles.categories}>
          <Text style={styles.sectionTitle}>
            Explore Categories
          </Text>

          <Text style={styles.sectionDescription}>
            Temukan event sesuai minatmu
          </Text>

          <View style={styles.categoryList}>
            {categories.map((category) => (
              <Pressable
                key={category.name}
                style={styles.categoryItem}
                onPress={() => router.push('/explore')}
              >
                <Text style={styles.categoryIcon}>
                  {category.icon}
                </Text>

                <Text style={styles.categoryText}>
                  {category.name}
                </Text>
              </Pressable>
            ))}
          </View>
        </View>

        {/* ABOUT SECTION */}

        <View style={styles.about}>
          <Text style={styles.aboutLabel}>ABOUT US</Text>

          <Text style={styles.aboutTitle}>
            Discover Music, Create Memories with TicketIn
          </Text>

          <Text style={styles.aboutDescription}>
            TicketIn merupakan platform pemesanan tiket acara yang
            dirancang untuk memberikan pengalaman yang mudah dan
            praktis bagi para pecinta musik dalam menemukan berbagai
            konser dan acara favorit mereka.
          </Text>

          <Text style={styles.aboutDescription}>
            Melalui TicketIn, pengguna dapat menjelajahi berbagai
            pilihan konser, melihat informasi acara, mengetahui
            harga tiket, serta melakukan pemesanan tiket melalui
            satu platform.
          </Text>

          <Text style={styles.aboutDescription}>
            Kami hadir untuk menghubungkan para penggemar dengan
            pengalaman musik yang mereka sukai. Dengan proses
            pemesanan yang sederhana dan informasi acara yang
            mudah diakses, TicketIn membantu pengguna merencanakan
            momen spesial mereka bersama musisi dan acara favorit.
          </Text>

          <Text style={styles.aboutDescription}>
            Temukan konser favoritmu, pesan tiketmu, dan nikmati
            pengalaman musik yang tidak terlupakan bersama TicketIn!
          </Text>
        </View>

        {/* POPULAR CONCERTS */}

        <View style={styles.concerts}>
          <View style={styles.concertHeader}>
            <View style={styles.concertHeading}>
              <Text style={styles.sectionTag}>
                DON'T MISS OUT
              </Text>

              <Text style={styles.concertTitle}>
                Popular Concerts 🔥
              </Text>

              <Text style={styles.sectionDescription}>
                Find and enjoy your favorite concerts!
              </Text>
            </View>

            <Pressable
              onPress={() => router.push('/explore')}
            >
              <Text style={styles.viewAll}>
                View All Events →
              </Text>
            </Pressable>
          </View>

          {/* LOADING */}

          {loading && (
            <View style={styles.emptyEvents}>
              <ActivityIndicator
                size="large"
                color={COLORS.primary}
              />

              <Text style={styles.loadingText}>
                Memuat daftar konser...
              </Text>
            </View>
          )}

          {/* ERROR */}

          {!loading && error !== '' && (
            <View style={styles.emptyEvents}>
              <Text style={styles.emptyEventTitle}>
                Gagal memuat event
              </Text>

              <Text style={styles.emptyEventDescription}>
                {error}
              </Text>

              <Pressable
                onPress={fetchEvents}
                style={styles.retryButton}
              >
                <Text style={styles.retryButtonText}>
                  Coba Lagi
                </Text>
              </Pressable>
            </View>
          )}

          {/* EMPTY DATA */}

          {!loading &&
            error === '' &&
            events.length === 0 && (
              <View style={styles.emptyEvents}>
                <Text style={styles.emptyEventTitle}>
                  Belum ada konser yang tersedia saat ini.
                </Text>
              </View>
            )}

          {/* EVENT LIST FROM API */}

          {!loading &&
            error === '' &&
            events.length > 0 && (
              <View style={styles.eventList}>
                {events.map((event) => (
                  <View
                    key={event.id}
                    style={styles.eventCard}
                  >
                    {/* POSTER */}

                    {event.poster ? (
                      <Image
                        source={{
                          uri: `${API_BASE_URL}/assets/image/${event.poster}`,
                        }}
                        style={styles.eventPoster}
                        resizeMode="cover"
                      />
                    ) : (
                      <View style={styles.posterPlaceholder}>
                        <Text style={styles.posterPlaceholderText}>
                          🎵 TicketIn
                        </Text>
                      </View>
                    )}

                    {/* EVENT INFORMATION */}

                    <View style={styles.eventInfo}>
                      <View style={styles.eventBadge}>
                        <Text style={styles.eventCategory}>
                          {event.category_name}
                        </Text>
                      </View>

                      <Text style={styles.eventName}>
                        {event.event_name}
                      </Text>

                      <Text style={styles.eventArtist}>
                        {event.artist_name}
                      </Text>

                      <Text style={styles.eventDetail}>
                        📅 {formatDate(event.event_date)}
                      </Text>

                      <Text style={styles.eventDetail}>
                        🕒 {event.start_time?.slice(0, 5)}
                      </Text>

                      <Text style={styles.eventDetail}>
                        📍 {event.venue}
                      </Text>

                      <View style={styles.eventDivider} />

                      {/* PRICE AND BUTTON */}

                      <View style={styles.eventBottom}>
                        <View style={styles.priceContainer}>
                          <Text style={styles.priceLabel}>
                            Starting from
                          </Text>

                          <Text style={styles.eventPrice}>
                            {formatPrice(event.starting_price)}
                          </Text>
                        </View>

                        <Pressable
                          style={styles.bookButton}
                          onPress={() =>
                            Alert.alert(
                              'Book Ticket',
                              `Kamu memilih ${event.event_name}. Fitur booking akan segera tersedia.`
                            )
                          }
                        >
                          <Text style={styles.bookButtonText}>
                            Book Ticket
                          </Text>
                        </Pressable>
                      </View>
                    </View>
                  </View>
                ))}
              </View>
            )}
        </View>

        {/* FOOTER */}

        <View style={styles.footer}>
          <Text style={styles.footerLogo}>TicketIn.</Text>

          <Text style={styles.footerDescription}>
            Find and enjoy your favorite events!
          </Text>

          <View style={styles.footerLinks}>
            <Pressable>
              <Text style={styles.footerLink}>Home</Text>
            </Pressable>

            <Pressable
              onPress={() =>
                Alert.alert(
                  'About',
                  'Discover Music, Create Memories with TicketIn'
                )
              }
            >
              <Text style={styles.footerLink}>About</Text>
            </Pressable>

            <Pressable
              onPress={() => router.push('/explore')}
            >
              <Text style={styles.footerLink}>Concerts</Text>
            </Pressable>
          </View>

          <View style={styles.footerDivider} />

          <Text style={styles.footerBottom}>
            © 2026 TicketIn. All Rights Reserved.
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: COLORS.background,
  },

  scrollContent: {
    paddingBottom: 12,
  },

  navbar: {
    minHeight: 70,
    paddingHorizontal: 22,
    paddingVertical: 12,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: '#FFFFFF',
  },

  logo: {
    fontSize: 27,
    fontWeight: 'bold',
    color: COLORS.primary,
  },

  navActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },

  loginButton: {
    paddingVertical: 10,
  },

  userGreeting: {
    color: COLORS.text,
    fontSize: 13,
    fontWeight: '600',
    maxWidth: 115,
  },

  disabledButton: {
    opacity: 0.6,
  },

  loginText: {
    color: COLORS.primary,
    fontSize: 14,
    fontWeight: '600',
  },

  registerButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 17,
    paddingVertical: 11,
    borderRadius: 8,
  },

  registerText: {
    color: '#FFFFFF',
    fontWeight: '600',
  },

  hero: {
    paddingHorizontal: 24,
    paddingVertical: 40,
    gap: 35,
  },

  heroContent: {
    gap: 18,
  },

  heroTag: {
    color: '#FFFFFF',
    backgroundColor: 'rgba(255,255,255,0.18)',
    alignSelf: 'flex-start',
    paddingHorizontal: 15,
    paddingVertical: 10,
    borderRadius: 30,
    fontSize: 11,
    fontWeight: 'bold',
  },

  heroTitle: {
    color: '#FFFFFF',
    fontSize: 34,
    lineHeight: 43,
    fontWeight: 'bold',
  },

  heroHighlight: {
    color: COLORS.yellow,
  },

  heroDescription: {
    color: '#eeeaff',
    fontSize: 14,
    lineHeight: 25,
  },

  heroButtons: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    alignItems: 'center',
    gap: 12,
  },

  primaryButton: {
    backgroundColor: '#FFDB48',
    paddingHorizontal: 17,
    paddingVertical: 14,
    borderRadius: 8,
  },

  primaryButtonText: {
    color: '#30216E',
    fontWeight: 'bold',
    fontSize: 13,
  },

  secondaryButton: {
    borderWidth: 1,
    borderColor: '#FFFFFF',
    paddingHorizontal: 17,
    paddingVertical: 13,
    borderRadius: 8,
  },

  secondaryButtonText: {
    color: '#FFFFFF',
    fontWeight: '600',
    fontSize: 13,
  },

  heroStats: {
    flexDirection: 'row',
    gap: 30,
    marginTop: 10,
  },

  statItem: {
    gap: 6,
  },

  statNumber: {
    color: COLORS.yellow,
    fontSize: 21,
    fontWeight: 'bold',
  },

  statLabel: {
    color: '#eeeaff',
    fontSize: 12,
  },

  heroVisual: {
    width: '100%',
    paddingHorizontal: 10,
    position: 'relative',
  },

  heroImageContainer: {
    height: 260,
    borderRadius: 24,
    overflow: 'hidden',
    borderWidth: 5,
    borderColor: 'rgba(255,255,255,0.3)',
    elevation: 8,
  },

  heroImage: {
    width: '100%',
    height: '100%',
  },

  floatingCardTop: {
    position: 'absolute',
    top: 18,
    left: 0,
    backgroundColor: '#FFFFFF',
    padding: 12,
    borderRadius: 12,
    elevation: 5,
  },

  floatingCardBottom: {
    position: 'absolute',
    bottom: 18,
    right: 0,
    backgroundColor: '#FFFFFF',
    padding: 12,
    borderRadius: 12,
    elevation: 5,
  },

  floatingText: {
    color: '#4931A0',
    fontSize: 11,
    fontWeight: 'bold',
  },

  searchSection: {
    paddingHorizontal: 22,
    paddingVertical: 25,
    backgroundColor: '#FFFFFF',
  },

  searchBox: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 12,
    backgroundColor: '#FFFFFF',
    elevation: 5,
  },

  searchIcon: {
    fontSize: 18,
  },

  searchInput: {
    flex: 1,
    minWidth: 0,
    color: COLORS.text,
    fontSize: 12,
    paddingVertical: 10,
  },

  searchButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 12,
    paddingVertical: 11,
    borderRadius: 8,
  },

  searchButtonText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: 'bold',
  },

  categories: {
    paddingHorizontal: 24,
    paddingVertical: 35,
    backgroundColor: '#FFFFFF',
  },

  sectionTitle: {
    color: COLORS.text,
    fontSize: 26,
    fontWeight: 'bold',
  },

  sectionDescription: {
    color: COLORS.muted,
    fontSize: 14,
    marginTop: 10,
    lineHeight: 22,
  },

  categoryList: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 12,
    marginTop: 25,
  },

  categoryItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    paddingHorizontal: 17,
    paddingVertical: 13,
    borderRadius: 30,
    backgroundColor: '#F3EFFF',
  },

  categoryIcon: {
    fontSize: 15,
  },

  categoryText: {
    color: '#5836BC',
    fontSize: 13,
    fontWeight: 'bold',
  },

  about: {
    paddingHorizontal: 25,
    paddingVertical: 55,
    backgroundColor: '#F9F8FF',
    alignItems: 'center',
  },

  aboutLabel: {
    color: COLORS.primary,
    fontSize: 13,
    fontWeight: 'bold',
    letterSpacing: 2,
    marginBottom: 15,
  },

  aboutTitle: {
    color: COLORS.text,
    fontSize: 27,
    lineHeight: 36,
    fontWeight: 'bold',
    textAlign: 'center',
    marginBottom: 20,
  },

  aboutDescription: {
    color: '#607477',
    fontSize: 14,
    lineHeight: 26,
    textAlign: 'center',
    marginBottom: 15,
  },

  concerts: {
    paddingHorizontal: 24,
    paddingVertical: 50,
    backgroundColor: COLORS.section,
  },

  concertHeader: {
    gap: 18,
    marginBottom: 25,
  },

  concertHeading: {
    gap: 8,
  },

  sectionTag: {
    color: COLORS.primary,
    fontSize: 12,
    fontWeight: 'bold',
    letterSpacing: 2,
  },

  concertTitle: {
    color: COLORS.text,
    fontSize: 27,
    fontWeight: 'bold',
    marginTop: 5,
  },

  viewAll: {
    color: COLORS.primary,
    fontWeight: 'bold',
    fontSize: 14,
  },

  eventList: {
    gap: 22,
  },

  eventCard: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    overflow: 'hidden',
    elevation: 3,
  },

  eventPoster: {
    width: '100%',
    height: 210,
    backgroundColor: '#EEEEEE',
  },

  posterPlaceholder: {
    width: '100%',
    height: 210,
    backgroundColor: '#EDE8FA',
    justifyContent: 'center',
    alignItems: 'center',
  },

  posterPlaceholderText: {
    color: COLORS.primary,
    fontSize: 20,
    fontWeight: 'bold',
  },

  eventInfo: {
    padding: 18,
    gap: 9,
  },

  eventBadge: {
    alignSelf: 'flex-start',
    backgroundColor: '#F3EFFF',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 20,
  },

  eventCategory: {
    color: COLORS.primary,
    fontSize: 12,
    fontWeight: 'bold',
  },

  eventName: {
    color: COLORS.text,
    fontSize: 19,
    fontWeight: 'bold',
  },

  eventArtist: {
    color: COLORS.muted,
    fontSize: 14,
  },

  eventDetail: {
    color: '#607477',
    fontSize: 13,
  },

  eventDivider: {
    height: 1,
    backgroundColor: '#EEEEEE',
    marginTop: 8,
  },

  eventBottom: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 10,
    gap: 10,
  },

  priceContainer: {
    flex: 1,
  },

  priceLabel: {
    color: COLORS.muted,
    fontSize: 11,
  },

  eventPrice: {
    color: COLORS.primary,
    fontSize: 17,
    fontWeight: 'bold',
    marginTop: 4,
  },

  bookButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 15,
    paddingVertical: 12,
    borderRadius: 8,
  },

  bookButtonText: {
    color: '#FFFFFF',
    fontSize: 12,
    fontWeight: 'bold',
  },

  emptyEvents: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 22,
    elevation: 2,
    alignItems: 'center',
  },

  loadingText: {
    color: COLORS.muted,
    fontSize: 13,
    marginTop: 12,
  },

  emptyEventTitle: {
    color: COLORS.text,
    fontSize: 15,
    fontWeight: 'bold',
    textAlign: 'center',
  },

  emptyEventDescription: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 22,
    marginTop: 10,
    textAlign: 'center',
  },

  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingVertical: 11,
    borderRadius: 8,
    marginTop: 18,
  },

  retryButtonText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
    fontSize: 13,
  },

  footer: {
    backgroundColor: COLORS.footer,
    paddingHorizontal: 25,
    paddingTop: 40,
    paddingBottom: 25,
    alignItems: 'center',
  },

  footerLogo: {
    color: '#A98AFF',
    fontSize: 28,
    fontWeight: 'bold',
    marginBottom: 12,
  },

  footerDescription: {
    color: '#D0CBE0',
    fontSize: 13,
    lineHeight: 22,
    textAlign: 'center',
    marginBottom: 25,
  },

  footerLinks: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 25,
    marginBottom: 25,
  },

  footerLink: {
    color: '#FFFFFF',
    fontSize: 13,
  },

  footerDivider: {
    width: '100%',
    height: 1,
    backgroundColor: 'rgba(255,255,255,0.15)',
    marginBottom: 20,
  },

  footerBottom: {
    color: '#BBB5D0',
    fontSize: 12,
    textAlign: 'center',
  },
});
