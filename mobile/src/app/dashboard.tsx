
import { useCallback, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  Alert,
  RefreshControl,
  Modal,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import { useFocusEffect, router } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../constants/api';

type User = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  role_id: number;
};

type Statistics = {
  total_bookings: number;
  paid_bookings: number;
  pending_bookings: number;
  expired_bookings: number;
  total_spending: number;
};

type Booking = {
  id: string;
  booking_code: string;
  booking_date: string;
  total_amount: string;
  status: string;
  event_name: string;
  event_date: string;
  venue: string;
};

type DashboardResponse = {
  status: string;
  message: string;
  data: {
    statistics: Statistics;
    recent_bookings: Booking[];
  };
};

const COLORS = {
  primary: '#6535D9',
  primaryDark: '#4D27B5',
  background: '#F8F7FC',
  white: '#FFFFFF',
  text: '#25204B',
  muted: '#888888',
  border: '#EAE7F2',
  green: '#219653',
  orange: '#E69A28',
  red: '#D64545',
};

const formatPrice = (price: number | string) =>
  `Rp${Number(price).toLocaleString('id-ID')}`;

const formatDate = (date: string) => {
  if (!date) return '-';

  return new Date(`${date.slice(0, 10)}T00:00:00`).toLocaleDateString(
    'id-ID',
    {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }
  );
};

const formatBookingDate = (date: string) => {
  if (!date) return '-';

  return new Date(date.replace(' ', 'T')).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
};

const getStatusColor = (status: string) => {
  switch (status.toLowerCase()) {
    case 'paid':
      return {
        background: '#E7F7ED',
        text: COLORS.green,
        label: 'Paid',
      };

    case 'pending':
      return {
        background: '#FFF4DE',
        text: COLORS.orange,
        label: 'Pending',
      };

    case 'expired':
      return {
        background: '#FDECEC',
        text: COLORS.red,
        label: 'Expired',
      };

    case 'cancelled':
      return {
        background: '#FDECEC',
        text: COLORS.red,
        label: 'Cancelled',
      };

    default:
      return {
        background: '#EEEEEE',
        text: COLORS.muted,
        label: status,
      };
  }
};

export default function DashboardScreen() {
  const [user, setUser] = useState<User | null>(null);

  const [statistics, setStatistics] = useState<Statistics>({
    total_bookings: 0,
    paid_bookings: 0,
    pending_bookings: 0,
    expired_bookings: 0,
    total_spending: 0,
  });

  const [recentBookings, setRecentBookings] = useState<Booking[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [menuVisible, setMenuVisible] = useState(false);
  const [error, setError] = useState('');

  // ========================================
  // FETCH DASHBOARD
  // ========================================

  const fetchDashboard = async () => {
    try {
      setError('');

      const token = await AsyncStorage.getItem('authToken');
      const userData = await AsyncStorage.getItem('userData');

      if (!token || !userData) {
        await AsyncStorage.multiRemove(['authToken', 'userData']);
        router.replace('/auth/login');
        return;
      }

      setUser(JSON.parse(userData) as User);

      const response = await fetch(
        `${API_BASE_URL}/api/v1/customer/dashboard`,
        {
          method: 'GET',
          headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
          },
        }
      );

      const result: DashboardResponse = await response.json();

      if (response.status === 401) {
        await AsyncStorage.multiRemove(['authToken', 'userData']);

        Alert.alert('Sesi Berakhir', 'Silakan login kembali.');
        router.replace('/auth/login');
        return;
      }

      if (!response.ok || result.status !== 'success') {
        throw new Error(
          result.message || 'Gagal mengambil data Dashboard.'
        );
      }

      setStatistics({
        total_bookings: result.data.statistics.total_bookings ?? 0,
        paid_bookings: result.data.statistics.paid_bookings ?? 0,
        pending_bookings: result.data.statistics.pending_bookings ?? 0,
        expired_bookings: result.data.statistics.expired_bookings ?? 0,
        total_spending: result.data.statistics.total_spending ?? 0,
      });

      setRecentBookings(result.data.recent_bookings ?? []);

    } catch (err) {
      console.error('Dashboard Error:', err);

      setError(
        err instanceof Error
          ? err.message
          : 'Tidak dapat mengambil data Dashboard.'
      );
    }
  };

  // ========================================
  // LOAD DASHBOARD
  // ========================================

  useFocusEffect(
    useCallback(() => {
      let isActive = true;

      const loadDashboard = async () => {
        setLoading(true);

        await fetchDashboard();

        if (isActive) {
          setLoading(false);
        }
      };

      loadDashboard();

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
    await fetchDashboard();
    setRefreshing(false);
  };

  // ========================================
  // LOGOUT
  // ========================================

  const handleLogout = () => {
    setMenuVisible(false);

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
              await AsyncStorage.multiRemove([
                'authToken',
                'userData',
              ]);

              setUser(null);
              router.replace('/');

            } catch (err) {
              console.error('Logout Error:', err);

              Alert.alert(
                'Logout Gagal',
                'Terjadi kesalahan saat menghapus sesi akun.'
              );

            } finally {
              setLoggingOut(false);
            }
          },
        },
      ]
    );
  };

  // ========================================
  // MENU NAVIGATION
  // ========================================

  const openMenuPage = (page: string) => {
    setMenuVisible(false);

    if (page === 'dashboard') return;

    if (page === 'explore') {
      router.push('/explore');
      return;
    }

    if (page === 'bookings') {
      router.push('/my-bookings');
      return;
    }

    if (page === 'tickets') {
      router.push('/my-tickets');
      return;
    }
  };

  // ========================================
  // STATISTIC CARD
  // ========================================

  const StatisticCard = ({
    title,
    value,
    icon,
    color,
    background,
    fullWidth = false,
  }: {
    title: string;
    value: string | number;
    icon: string;
    color: string;
    background: string;
    fullWidth?: boolean;
  }) => (
    <View
      style={[
        styles.statCard,
        { backgroundColor: background },
        fullWidth && styles.statCardFullWidth,
      ]}
    >
      <View style={styles.statCardLeft}>
        <Text style={styles.statIcon}>{icon}</Text>
        <Text style={[styles.statTitle, { color }]}>{title}</Text>
      </View>

      <Text
        style={[
          styles.statValue,
          { color },
          fullWidth && styles.statValueFullWidth,
        ]}
        numberOfLines={1}
        adjustsFontSizeToFit
      >
        {value}
      </Text>
    </View>
  );

  // ========================================
  // SIDEBAR
  // ========================================

  const SidebarMenu = () => (
    <Modal
      visible={menuVisible}
      transparent
      animationType="fade"
      statusBarTranslucent
      onRequestClose={() => setMenuVisible(false)}
    >
      <View style={styles.modalContainer}>
        <Pressable
          style={styles.modalOverlay}
          onPress={() => setMenuVisible(false)}
        />

        <View style={styles.sidebar}>
          <View style={styles.sidebarHeader}>
            <Text style={styles.sidebarLogo}>TicketIn.</Text>

            <Pressable
              onPress={() => setMenuVisible(false)}
              style={styles.closeButtonContainer}
            >
              <Text style={styles.closeButton}>✕</Text>
            </Pressable>
          </View>

          <View style={styles.profileSection}>
            <View style={styles.profileAvatar}>
              <Text style={styles.profileAvatarText}>
                {user?.name?.charAt(0).toUpperCase() || 'C'}
              </Text>
            </View>

            <View style={styles.profileInfo}>
              <Text style={styles.profileName}>
                {user?.name || 'Customer'}
              </Text>

              <Text style={styles.profileEmail} numberOfLines={1}>
                {user?.email || ''}
              </Text>
            </View>
          </View>

          <Text style={styles.menuSectionTitle}>MAIN MENU</Text>

          <Pressable
            style={styles.sidebarItemActive}
            onPress={() => openMenuPage('dashboard')}
          >
            <Text style={styles.sidebarItemIconActive}>▦</Text>
            <Text style={styles.sidebarItemTextActive}>Dashboard</Text>
          </Pressable>

          <Pressable
            style={styles.sidebarItem}
            onPress={() => openMenuPage('bookings')}
          >
            <Text style={styles.sidebarItemIcon}>🎟</Text>
            <Text style={styles.sidebarItemText}>My Bookings</Text>
          </Pressable>

          <Pressable
            style={styles.sidebarItem}
            onPress={() => openMenuPage('tickets')}
          >
            <Text style={styles.sidebarItemIcon}>▣</Text>
            <Text style={styles.sidebarItemText}>My E-Tickets</Text>
          </Pressable>

          <Pressable
            style={styles.sidebarItem}
            onPress={() => openMenuPage('explore')}
          >
            <Text style={styles.sidebarItemIcon}>◈</Text>
            <Text style={styles.sidebarItemText}>Explore Events</Text>
          </Pressable>

          <View style={styles.sidebarDivider} />

          <Pressable
            style={styles.sidebarItem}
            onPress={handleLogout}
            disabled={loggingOut}
          >
            <Text style={styles.sidebarLogoutIcon}>↪</Text>
            <Text style={styles.sidebarLogout}>
              {loggingOut ? 'Logging out...' : 'Logout'}
            </Text>
          </Pressable>

          <View style={styles.sidebarFooter}>
            <Text style={styles.sidebarFooterText}>
              TicketIn. Customer App
            </Text>
            <Text style={styles.sidebarVersion}>Version 1.0.0</Text>
          </View>
        </View>
      </View>
    </Modal>
  );

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="light" />

      <SidebarMenu />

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
          <View style={styles.headerLeft}>
            <Pressable
              style={styles.menuButton}
              onPress={() => setMenuVisible(true)}
            >
              <Text style={styles.menuIcon}>☰</Text>
            </Pressable>

            <View>
              <Text style={styles.logo}>TicketIn.</Text>
              <Text style={styles.headerSubtitle}>
                Customer Dashboard
              </Text>
            </View>
          </View>

          <Pressable
            style={styles.headerProfile}
            onPress={() => setMenuVisible(true)}
          >
            <Text style={styles.headerAvatar}>
              {user?.name?.charAt(0).toUpperCase() || 'C'}
            </Text>
          </Pressable>
        </View>

        {/* WELCOME */}

        <View style={styles.welcomeSection}>
          <Text style={styles.welcomeLabel}>CUSTOMER DASHBOARD</Text>
          <Text style={styles.welcomeTitle}>Welcome back,</Text>
          <Text style={styles.userName}>
            {user?.name || 'Customer'}!
          </Text>

          <Text style={styles.welcomeDescription}>
            Berikut adalah ringkasan aktivitas pemesanan tiket konser
            kamu di TicketIn.
          </Text>
        </View>

        {/* LOADING */}

        {loading && (
          <View style={styles.loadingContainer}>
            <ActivityIndicator size="large" color={COLORS.primary} />
            <Text style={styles.loadingText}>
              Memuat Dashboard...
            </Text>
          </View>
        )}

        {/* ERROR */}

        {!loading && error !== '' && (
          <View style={styles.errorContainer}>
            <Text style={styles.errorTitle}>
              Gagal Memuat Dashboard
            </Text>

            <Text style={styles.errorDescription}>{error}</Text>

            <Pressable
              style={styles.retryButton}
              onPress={handleRefresh}
            >
              <Text style={styles.retryText}>Coba Lagi</Text>
            </Pressable>
          </View>
        )}

        {/* DASHBOARD CONTENT */}

        {!loading && error === '' && (
          <>
            {/* STATISTICS */}

            <View style={styles.statisticsSection}>
              <Text style={styles.sectionTitle}>Overview</Text>

              <Text style={styles.sectionDescription}>
                Ringkasan aktivitas akun kamu.
              </Text>

              {/* FOUR STATISTIC CARDS */}

              <View style={styles.statisticsGrid}>
                <StatisticCard
                  title="Total Bookings"
                  value={statistics.total_bookings}
                  icon="🎟️"
                  color="#6535D9"
                  background="#F0EAFF"
                />

                <StatisticCard
                  title="Paid Bookings"
                  value={statistics.paid_bookings}
                  icon="✓"
                  color="#219653"
                  background="#E7F7ED"
                />

                <StatisticCard
                  title="Pending Bookings"
                  value={statistics.pending_bookings}
                  icon="◷"
                  color="#D18B21"
                  background="#FFF4DE"
                />

                <StatisticCard
                  title="Expired Bookings"
                  value={statistics.expired_bookings}
                  icon="⌛"
                  color="#D64545"
                  background="#FDECEC"
                />
              </View>

              {/* TOTAL SPENDING - FULL WIDTH */}

              <View style={styles.spendingContainer}>
                <StatisticCard
                  title="Total Spending"
                  value={formatPrice(statistics.total_spending)}
                  icon="💰"
                  color="#B83280"
                  background="#FCECF5"
                  fullWidth
                />
              </View>
            </View>

            {/* RECENT BOOKINGS */}

            <View style={styles.bookingsSection}>
              <View style={styles.sectionHeader}>
                <View>
                  <Text style={styles.sectionTitle}>
                    Recent Bookings
                  </Text>

                  <Text style={styles.sectionDescription}>
                    Lima pemesanan terakhir kamu.
                  </Text>
                </View>
              </View>

              {recentBookings.length === 0 ? (
                <View style={styles.emptyContainer}>
                  <Text style={styles.emptyIcon}>🎫</Text>

                  <Text style={styles.emptyTitle}>
                    Belum Ada Booking
                  </Text>

                  <Text style={styles.emptyDescription}>
                    Kamu belum memiliki riwayat pemesanan tiket.
                    Yuk, temukan konser favoritmu!
                  </Text>

                  <Pressable
                    style={styles.exploreButton}
                    onPress={() => router.push('/explore')}
                  >
                    <Text style={styles.exploreButtonText}>
                      Explore Events
                    </Text>
                  </Pressable>
                </View>
              ) : (
                <View style={styles.bookingList}>
                  {recentBookings.map((booking) => {
                    const status = getStatusColor(booking.status);

                    return (
                      <View
                        key={booking.id}
                        style={styles.bookingCard}
                      >
                        <View style={styles.bookingTop}>
                          <View style={styles.bookingIcon}>
                            <Text style={styles.bookingIconText}>
                              🎵
                            </Text>
                          </View>

                          <View style={styles.bookingInfo}>
                            <Text style={styles.eventName}>
                              {booking.event_name}
                            </Text>

                            <Text style={styles.bookingCode}>
                              {booking.booking_code}
                            </Text>
                          </View>
                        </View>

                        <View style={styles.bookingDivider} />

                        <View style={styles.bookingDetails}>
                          <Text style={styles.detailLabel}>
                            Tanggal Event
                          </Text>

                          <Text style={styles.detailValue}>
                            {formatDate(booking.event_date)}
                          </Text>

                          <Text style={styles.detailLabel}>Venue</Text>

                          <Text style={styles.detailValue}>
                            {booking.venue}
                          </Text>

                          <Text style={styles.detailLabel}>
                            Tanggal Booking
                          </Text>

                          <Text style={styles.detailValue}>
                            {formatBookingDate(booking.booking_date)}
                          </Text>
                        </View>

                        <View style={styles.bookingFooter}>
                          <View style={styles.amountContainer}>
                            <Text style={styles.amountLabel}>
                              Total Pembayaran
                            </Text>

                            <Text style={styles.amountValue}>
                              {formatPrice(booking.total_amount)}
                            </Text>
                          </View>

                          <View
                            style={[
                              styles.statusBadge,
                              { backgroundColor: status.background },
                            ]}
                          >
                            <Text
                              style={[
                                styles.statusText,
                                { color: status.text },
                              ]}
                            >
                              {status.label}
                            </Text>
                          </View>
                        </View>
                      </View>
                    );
                  })}
                </View>
              )}
            </View>

            {/* EXPLORE BANNER */}

            <View style={styles.banner}>
              <Text style={styles.bannerTitle}>
                Ready for your next concert?
              </Text>

              <Text style={styles.bannerDescription}>
                Temukan event menarik dan ciptakan pengalaman yang
                tidak terlupakan.
              </Text>

              <Pressable
                style={styles.bannerButton}
                onPress={() => router.push('/explore')}
              >
                <Text style={styles.bannerButtonText}>
                  Explore Events →
                </Text>
              </Pressable>
            </View>
          </>
        )}

        {/* FOOTER */}

        <View style={styles.footer}>
          <Text style={styles.footerLogo}>TicketIn.</Text>

          <Text style={styles.footerText}>
            Find your favorite events and create unforgettable
            memories.
          </Text>

          <Text style={styles.copyright}>
            © 2026 TicketIn. All Rights Reserved.
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

// ==========================================
// STYLES
// ==========================================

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
    backgroundColor: '#25204B',
    minHeight: 85,
    paddingHorizontal: 20,
    paddingVertical: 15,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },

  headerLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 13,
  },

  menuButton: {
    width: 40,
    height: 40,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: 9,
    backgroundColor: '#41366D',
  },

  menuIcon: {
    color: '#FFFFFF',
    fontSize: 25,
  },

  logo: {
    color: '#FFFFFF',
    fontSize: 25,
    fontWeight: 'bold',
  },

  headerSubtitle: {
    color: '#D0CBE0',
    fontSize: 11,
    marginTop: 3,
  },

  headerProfile: {
    width: 39,
    height: 39,
    borderRadius: 20,
    backgroundColor: '#6535D9',
    justifyContent: 'center',
    alignItems: 'center',
  },

  headerAvatar: {
    color: '#FFFFFF',
    fontSize: 17,
    fontWeight: 'bold',
  },

  // SIDEBAR

  modalContainer: {
    flex: 1,
    flexDirection: 'row',
  },

  modalOverlay: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: 'rgba(0, 0, 0, 0.55)',
  },

  sidebar: {
    width: '78%',
    maxWidth: 310,
    height: '100%',
    backgroundColor: '#25204B',
    paddingTop: 55,
    paddingHorizontal: 20,
    elevation: 15,
  },

  sidebarHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 25,
  },

  sidebarLogo: {
    color: '#FFFFFF',
    fontSize: 27,
    fontWeight: 'bold',
  },

  closeButtonContainer: {
    width: 35,
    height: 35,
    justifyContent: 'center',
    alignItems: 'center',
  },

  closeButton: {
    color: '#FFFFFF',
    fontSize: 22,
  },

  profileSection: {
    backgroundColor: '#39315F',
    padding: 14,
    borderRadius: 11,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    marginBottom: 27,
  },

  profileAvatar: {
    width: 43,
    height: 43,
    borderRadius: 22,
    backgroundColor: '#6535D9',
    justifyContent: 'center',
    alignItems: 'center',
  },

  profileAvatarText: {
    color: '#FFFFFF',
    fontSize: 19,
    fontWeight: 'bold',
  },

  profileInfo: {
    flex: 1,
  },

  profileName: {
    color: '#FFFFFF',
    fontSize: 14,
    fontWeight: 'bold',
  },

  profileEmail: {
    color: '#D0CBE0',
    fontSize: 10,
    marginTop: 5,
  },

  menuSectionTitle: {
    color: '#AFA5D0',
    fontSize: 11,
    fontWeight: 'bold',
    letterSpacing: 1.5,
    marginBottom: 13,
  },

  sidebarItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 13,
    paddingVertical: 15,
    paddingHorizontal: 13,
    borderRadius: 8,
    marginBottom: 5,
  },

  sidebarItemActive: {
    backgroundColor: '#6535D9',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 13,
    paddingVertical: 15,
    paddingHorizontal: 13,
    borderRadius: 8,
    marginBottom: 5,
  },

  sidebarItemIcon: {
    color: '#FFFFFF',
    fontSize: 18,
    width: 22,
    textAlign: 'center',
  },

  sidebarItemIconActive: {
    color: '#FFFFFF',
    fontSize: 19,
    width: 22,
    textAlign: 'center',
  },

  sidebarItemText: {
    color: '#E5E0F2',
    fontSize: 14,
  },

  sidebarItemTextActive: {
    color: '#FFFFFF',
    fontSize: 14,
    fontWeight: 'bold',
  },

  sidebarDivider: {
    height: 1,
    backgroundColor: '#514873',
    marginVertical: 20,
  },

  sidebarLogoutIcon: {
    color: '#FFAAAA',
    fontSize: 20,
    width: 22,
    textAlign: 'center',
  },

  sidebarLogout: {
    color: '#FFAAAA',
    fontSize: 14,
    fontWeight: '600',
  },

  sidebarFooter: {
    marginTop: 'auto',
    paddingVertical: 25,
    alignItems: 'center',
  },

  sidebarFooterText: {
    color: '#D0CBE0',
    fontSize: 11,
  },

  sidebarVersion: {
    color: '#938BAE',
    fontSize: 10,
    marginTop: 6,
  },

  // WELCOME

  welcomeSection: {
    paddingHorizontal: 23,
    paddingVertical: 30,
    backgroundColor: '#FFFFFF',
  },

  welcomeLabel: {
    color: COLORS.primary,
    fontSize: 11,
    fontWeight: 'bold',
    letterSpacing: 2,
    marginBottom: 12,
  },

  welcomeTitle: {
    color: COLORS.text,
    fontSize: 23,
    fontWeight: 'bold',
  },

  userName: {
    color: COLORS.primary,
    fontSize: 28,
    fontWeight: 'bold',
    marginTop: 3,
  },

  welcomeDescription: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 22,
    marginTop: 12,
  },

  // LOADING & ERROR

  loadingContainer: {
    padding: 45,
    alignItems: 'center',
  },

  loadingText: {
    color: COLORS.muted,
    marginTop: 12,
    fontSize: 13,
  },

  errorContainer: {
    margin: 22,
    backgroundColor: '#FFFFFF',
    padding: 25,
    borderRadius: 14,
    alignItems: 'center',
    elevation: 2,
  },

  errorTitle: {
    fontSize: 17,
    fontWeight: 'bold',
    color: COLORS.red,
  },

  errorDescription: {
    color: COLORS.muted,
    fontSize: 13,
    textAlign: 'center',
    lineHeight: 21,
    marginTop: 10,
  },

  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 22,
    paddingVertical: 12,
    borderRadius: 8,
    marginTop: 18,
  },

  retryText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
  },

  // STATISTICS

  statisticsSection: {
    paddingHorizontal: 20,
    paddingTop: 30,
    paddingBottom: 20,
  },

  sectionTitle: {
    fontSize: 21,
    fontWeight: 'bold',
    color: COLORS.text,
  },

  sectionDescription: {
    fontSize: 12,
    color: COLORS.muted,
    marginTop: 6,
    marginBottom: 18,
  },

  statisticsGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    rowGap: 12,
    columnGap: 0,
  },

  statCard: {
    width: '48%',
    minHeight: 125,
    borderRadius: 13,
    padding: 15,
    justifyContent: 'space-between',
  },

  statCardLeft: {
    flex: 1,
  },

  statIcon: {
    fontSize: 20,
  },

  statTitle: {
    fontSize: 11,
    fontWeight: '600',
    marginTop: 10,
  },

  statValue: {
    fontSize: 21,
    fontWeight: 'bold',
    marginTop: 5,
  },

  // TOTAL SPENDING

  spendingContainer: {
    marginTop: 12,
  },

  statCardFullWidth: {
    width: '100%',
    minHeight: 145,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 22,
    paddingVertical: 22,
  },

  statValueFullWidth: {
    fontSize: 27,
    textAlign: 'right',
    flexShrink: 1,
    marginLeft: 12,
  },

  // RECENT BOOKINGS

  bookingsSection: {
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 25,
    backgroundColor: '#F1EFF8',
  },

  sectionHeader: {
    marginBottom: 5,
  },

  bookingList: {
    gap: 15,
  },

  bookingCard: {
    backgroundColor: '#FFFFFF',
    padding: 16,
    borderRadius: 14,
    elevation: 2,
  },

  bookingTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
  },

  bookingIcon: {
    width: 45,
    height: 45,
    borderRadius: 12,
    backgroundColor: '#F0EAFF',
    alignItems: 'center',
    justifyContent: 'center',
  },

  bookingIconText: {
    fontSize: 21,
  },

  bookingInfo: {
    flex: 1,
  },

  eventName: {
    color: COLORS.text,
    fontSize: 14,
    fontWeight: 'bold',
  },

  bookingCode: {
    color: COLORS.muted,
    fontSize: 10,
    marginTop: 5,
  },

  bookingDivider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: 15,
  },

  bookingDetails: {
    gap: 5,
  },

  detailLabel: {
    color: COLORS.muted,
    fontSize: 11,
    marginTop: 5,
  },

  detailValue: {
    color: COLORS.text,
    fontSize: 12,
    fontWeight: '600',
  },

  bookingFooter: {
    borderTopWidth: 1,
    borderTopColor: COLORS.border,
    marginTop: 15,
    paddingTop: 14,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    gap: 8,
  },

  amountContainer: {
    flex: 1,
  },

  amountLabel: {
    color: COLORS.muted,
    fontSize: 10,
  },

  amountValue: {
    color: COLORS.primary,
    fontSize: 16,
    fontWeight: 'bold',
    marginTop: 5,
  },

  statusBadge: {
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 20,
  },

  statusText: {
    fontSize: 11,
    fontWeight: 'bold',
  },

  // EMPTY BOOKINGS

  emptyContainer: {
    backgroundColor: '#FFFFFF',
    padding: 25,
    borderRadius: 14,
    alignItems: 'center',
  },

  emptyIcon: {
    fontSize: 40,
    marginBottom: 12,
  },

  emptyTitle: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
  },

  emptyDescription: {
    color: COLORS.muted,
    fontSize: 12,
    textAlign: 'center',
    lineHeight: 20,
    marginTop: 10,
  },

  exploreButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingVertical: 12,
    borderRadius: 8,
    marginTop: 18,
  },

  exploreButtonText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
    fontSize: 12,
  },

  // EXPLORE BANNER

  banner: {
    backgroundColor: '#25204B',
    marginHorizontal: 20,
    marginVertical: 25,
    padding: 23,
    borderRadius: 15,
  },

  bannerTitle: {
    color: '#FFFFFF',
    fontSize: 19,
    fontWeight: 'bold',
  },

  bannerDescription: {
    color: '#D0CBE0',
    fontSize: 12,
    lineHeight: 21,
    marginTop: 10,
  },

  bannerButton: {
    backgroundColor: '#FFE45C',
    alignSelf: 'flex-start',
    paddingHorizontal: 17,
    paddingVertical: 12,
    borderRadius: 8,
    marginTop: 18,
  },

  bannerButtonText: {
    color: '#30216E',
    fontSize: 12,
    fontWeight: 'bold',
  },

  // FOOTER

  footer: {
    backgroundColor: '#25204B',
    paddingHorizontal: 25,
    paddingVertical: 30,
    alignItems: 'center',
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
    lineHeight: 20,
    marginTop: 10,
  },

  copyright: {
    color: '#BBB5D0',
    fontSize: 10,
    marginTop: 22,
  },
});
